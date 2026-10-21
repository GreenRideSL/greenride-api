<?php

namespace Tests\Feature;

use App\Models\RentalBike;
use App\Models\RentalShop;
use App\Models\User;
use App\Services\PhotoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogPhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().'/greenride-catalog-'.Str::uuid());
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        Storage::fake('public');
    }

    public function test_shop_and_bike_create_and_edit_store_landscape_jpegs(): void
    {
        $owner = User::factory()->provider()->create();
        foreach (['shop', 'bike'] as $kind) {
            Sanctum::actingAs($owner->fresh());
            $response = $this->post('/api/v1/my-shop'.($kind === 'bike' ? '/bikes' : ''), [
                'payload' => json_encode($this->fields($kind)),
                'images' => [UploadedFile::fake()->image('cropped.png', 960, 540)],
            ], ['Accept' => 'application/json'])->assertCreated();

            $id = $response->json("data.$kind.id");
            $urls = $response->json("data.$kind.image_urls");
            $this->assertStoredPhoto($urls[0]);
            $path = '/api/v1/rental-'.($kind === 'shop' ? 'shops' : 'bikes').'/'.$id;
            $edited = $this->post($path, [
                '_method' => 'PATCH',
                'payload' => json_encode($this->fields($kind) + ['image_urls' => $urls]),
                'images' => [UploadedFile::fake()->image('another.png', 640, 360)],
            ], ['Accept' => 'application/json'])->assertOk();

            $editedUrls = $edited->json("data.$kind.image_urls");
            $this->assertCount(2, $editedUrls);
            $this->assertSame($urls[0], $editedUrls[0]);
            $this->assertStoredPhoto($editedUrls[1]);
            $this->get($editedUrls[1])->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        }
    }

    public function test_invalid_or_uncropped_images_leave_existing_shop_and_bike_photos_unchanged(): void
    {
        $owner = User::factory()->provider()->create();
        $shop = RentalShop::factory()->create(['owner_id' => $owner->id, 'image_urls' => ['https://example.com/existing.jpg']]);
        $bike = RentalBike::factory()->create(['shop_id' => $shop->id, 'image_urls' => ['https://example.com/existing.jpg']]);
        Sanctum::actingAs($owner);

        foreach (['shop' => $shop, 'bike' => $bike] as $kind => $model) {
            $path = '/api/v1/rental-'.($kind === 'shop' ? 'shops' : 'bikes').'/'.$model->id;
            foreach ([
                UploadedFile::fake()->image('square.png', 320, 320),
                UploadedFile::fake()->createWithContent('invalid.png', 'not an image'),
            ] as $image) {
                $this->post($path, [
                    '_method' => 'PATCH',
                    'payload' => json_encode($this->fields($kind)),
                    'images' => [$image],
                ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('images.0');
                $this->assertSame(['https://example.com/existing.jpg'], $model->fresh()->image_urls);
            }
            // Existing photos do not need to be cropped again to edit text.
            $this->patchJson($path, $this->fields($kind))->assertOk();
        }
        $this->assertSame([], Storage::disk('public')->allFiles('rental-images'));
    }

    public function test_detailed_photos_are_compressed_below_200_kb_without_losing_the_ratio(): void
    {
        $image = imagecreatetruecolor(960, 540);
        try {
            for ($y = 0; $y < 540; $y++) {
                for ($x = 0; $x < 960; $x++) {
                    imagesetpixel($image, $x, $y, mt_rand(0, 0xffffff));
                }
            }
            ob_start();
            imagepng($image);
            $bytes = ob_get_clean();
        } finally {
            imagedestroy($image);
        }
        $this->assertGreaterThan(200 * 1024, strlen($bytes));
        $path = app(PhotoService::class)->store(UploadedFile::fake()->createWithContent('detail.png', $bytes), landscape: true);
        $this->assertStoredPhoto('/api/v1/'.$path);
    }

    private function assertStoredPhoto(string $url): void
    {
        $bytes = Storage::disk('public')->get('rental-images/'.basename($url));
        $size = getimagesizefromstring($bytes);
        $this->assertSame('image/jpeg', $size['mime']);
        $this->assertSame($size[0] * 9, $size[1] * 16);
        $this->assertLessThanOrEqual(1024, $size[0]);
        $this->assertLessThanOrEqual(200 * 1024, strlen($bytes));
    }

    private function fields(string $kind): array
    {
        return $kind === 'shop'
            ? ['name' => 'Photo shop', 'address' => 'Colombo', 'hours' => ['monday' => [['open' => '08:00', 'close' => '18:00']]], 'accepting_rentals' => true]
            : ['name' => 'Photo bike', 'type' => 'Road', 'stock_quantity' => 1, 'hourly_rate_minor' => 1000, 'is_available' => true];
    }

    public function test_catalog_uses_lkr_without_changing_price_amounts_and_rejects_other_currencies(): void
    {
        $owner = User::factory()->provider()->create();
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/my-shop', $this->fields('shop') + ['currency' => 'USD'])
            ->assertUnprocessable()->assertJsonValidationErrors('currency');
        $this->postJson('/api/v1/my-shop', $this->fields('shop'))
            ->assertCreated()->assertJsonPath('data.shop.currency', 'LKR');
        Sanctum::actingAs($owner->fresh());
        $this->postJson('/api/v1/my-shop/bikes', $this->fields('bike') + ['currency' => 'USD'])
            ->assertUnprocessable()->assertJsonValidationErrors('currency');
        $this->postJson('/api/v1/my-shop/bikes', array_replace($this->fields('bike'), ['hourly_rate_minor' => 12345]))
            ->assertCreated()->assertJsonPath('data.bike.currency', 'LKR')->assertJsonPath('data.bike.hourly_rate_minor', 12345);
    }
}
