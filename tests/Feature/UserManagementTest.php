<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        Storage::fake('public');
    }

    private function account(): array
    {
        return ['name' => 'New Provider', 'email' => 'provider@example.com', 'role' => 'provider', 'password' => 'SecurePassword12!', 'password_confirmation' => 'SecurePassword12!'];
    }

    public function test_all_user_endpoints_require_an_administrator(): void
    {
        $target = User::factory()->create();
        $this->getJson('/api/v1/users')->assertUnauthorized();
        foreach (['rider', 'provider'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]));
            $this->getJson('/api/v1/users')->assertForbidden();
            $this->postJson('/api/v1/users', $this->account())->assertForbidden();
            $this->patchJson('/api/v1/users/'.$target->id, ['name' => 'Changed', 'email' => $target->email])->assertForbidden();
            $this->deleteJson('/api/v1/users/'.$target->id)->assertForbidden();
        }
        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => $target->name]);
    }

    public function test_listing_search_filters_counts_and_pagination_use_database_records(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $rider = User::factory()->create(['name' => 'Rider Alpha']);
        $provider = User::factory()->provider()->create(['name' => 'Provider Beta']);
        $this->getJson('/api/v1/users?per_page=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.last_page', 3)->assertJsonPath('meta.total_users', 3);
        $this->getJson('/api/v1/users?per_page=1&page=2')->assertOk()->assertJsonPath('data.0.id', $rider->id);
        $this->getJson('/api/v1/users?role=provider&q=Beta')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $provider->id);
        $this->getJson('/api/v1/users?q='.urlencode('#U-'.$rider->id))->assertOk()->assertJsonPath('data.0.id', $rider->id);
        $this->getJson('/api/v1/users?q='.urlencode($provider->email))->assertOk()->assertJsonPath('data.0.id', $provider->id);
        $this->getJson('/api/v1/users?role=rider&q=Beta')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_create_and_update_persist_normalized_details_without_exposing_passwords(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $response = $this->postJson('/api/v1/users', array_replace($this->account(), ['email' => ' PROVIDER@EXAMPLE.COM ']))
            ->assertCreated()->assertJsonPath('data.email', 'provider@example.com')->assertJsonPath('data.role', 'provider')->assertJsonMissingPath('data.password');
        $id = $response->json('data.id');
        $this->assertTrue(Hash::check('SecurePassword12!', User::findOrFail($id)->password));
        $this->patchJson('/api/v1/users/'.$id, ['name' => 'Updated Provider', 'email' => 'changed@example.com'])
            ->assertOk()->assertJsonPath('data.name', 'Updated Provider');
        $this->assertDatabaseHas('users', ['id' => $id, 'name' => 'Updated Provider', 'email' => 'changed@example.com', 'role' => 'provider', 'email_verified_at' => null]);
        $this->postJson('/api/v1/users', array_replace($this->account(), ['email' => 'rider@example.com', 'role' => 'rider']))->assertCreated()->assertJsonPath('data.role', 'rider');
    }

    public function test_validation_blocks_duplicates_weak_passwords_mismatches_and_role_changes(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $target = User::factory()->create(['email' => 'taken@example.com']);
        $this->postJson('/api/v1/users', array_replace($this->account(), ['email' => $target->email, 'password' => 'short', 'role' => 'admin']))
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password', 'role']);
        $this->postJson('/api/v1/users', array_replace($this->account(), ['password_confirmation' => 'DifferentPassword12!']))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->patchJson('/api/v1/users/'.$target->id, ['name' => 'Changed', 'email' => $target->email, 'role' => 'provider'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'rider']);
    }

    public function test_square_photo_is_compressed_replaced_and_deleted_with_the_account(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $image = imagecreatetruecolor(768, 768);
        for ($y = 0; $y < 768; $y++) {
            for ($x = 0; $x < 768; $x++) {
                imagesetpixel($image, $x, $y, (($x * 73856093) ^ ($y * 19349663)) & 0xFFFFFF);
            }
        }
        ob_start();
        imagepng($image);
        $original = ob_get_clean();
        imagedestroy($image);
        $this->assertGreaterThan(200 * 1024, strlen($original));
        $photo = UploadedFile::fake()->createWithContent('square.png', $original);
        $response = $this->post('/api/v1/users', $this->account() + ['avatar' => $photo], ['Accept' => 'application/json'])->assertCreated();
        $user = User::findOrFail($response->json('data.id'));
        $path = $user->avatar_path;
        Storage::disk('public')->assertExists($path);
        $bytes = Storage::disk('public')->get($path);
        $this->assertLessThanOrEqual(200 * 1024, strlen($bytes));
        $this->assertSame('image/jpeg', getimagesizefromstring($bytes)['mime']);
        $this->assertSame(768, getimagesizefromstring($bytes)[0]);
        $this->assertStringContainsString('/storage/user-avatars/', $response->json('data.avatar_url'));
        // Exercise the multipart method override used by the Flutter client.
        $this->post('/api/v1/users/'.$user->id, ['_method' => 'PATCH', 'name' => $user->name, 'email' => $user->email, 'avatar' => UploadedFile::fake()->image('replacement.png', 300, 300)], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('public')->assertMissing($path);
        $replacement = $user->fresh()->avatar_path;
        Storage::disk('public')->assertExists($replacement);
        $user->createToken('session');
        Reservation::factory()->create(['user_id' => $user->id]);
        $this->deleteJson('/api/v1/users/'.$user->id)->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
        $this->assertDatabaseMissing('reservations', ['user_id' => $user->id]);
        Storage::disk('public')->assertMissing($replacement);
    }

    public function test_non_square_and_non_image_uploads_are_rejected_without_creating_accounts(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        foreach ([UploadedFile::fake()->image('wide.jpg', 600, 300), UploadedFile::fake()->createWithContent('fake.jpg', '<script>bad</script>')] as $photo) {
            $this->post('/api/v1/users', $this->account() + ['avatar' => $photo], ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors('avatar');
        }
        $this->assertDatabaseMissing('users', ['email' => 'provider@example.com']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->deleteJson('/api/v1/users/'.$admin->id)->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
