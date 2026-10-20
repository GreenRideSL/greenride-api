<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Keep test uploads and logs isolated from application storage.
        $this->app->useStoragePath(sys_get_temp_dir().'/greenride-profile-'.Str::uuid());
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        Storage::fake('public');
    }

    public function test_every_role_can_upload_their_own_photo_and_cannot_target_another_user(): void
    {
        $other = User::factory()->create();
        foreach (['rider', 'provider', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $verifiedAt = $user->email_verified_at->toDateTimeString();
            Sanctum::actingAs($user);
            $response = $this->post('/api/v1/profile', [
                '_method' => 'PATCH',
                'email' => $user->email,
                'user_id' => $other->id,
                'role' => 'admin',
                'avatar' => UploadedFile::fake()->image('cropped.png', 320, 320),
            ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.avatar_updated', true);

            $user->refresh();
            $url = $response->json('data.profile.avatar_url');
            $this->assertNotNull($url);
            $this->assertSame($user->avatarUrl(), $url);
            $this->assertSame($role, $user->role);
            $this->assertSame($verifiedAt, $user->email_verified_at->toDateTimeString());
            $this->assertNull($other->fresh()->avatar_path);
            Storage::disk('public')->assertExists($user->avatar_path);
            $bytes = Storage::disk('public')->get($user->avatar_path);
            $this->assertLessThanOrEqual(200 * 1024, strlen($bytes));
            $this->assertSame([320, 320], array_slice(getimagesizefromstring($bytes), 0, 2));
            $this->getJson('/api/v1/profile')->assertOk()->assertJsonPath('data.profile.avatar_url', $url);
            $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.user.avatar_url', $url);
            $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.user.avatar_url', $url);
        }
    }

    public function test_replacement_removes_the_old_photo_after_success_and_rejects_invalid_images(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->post('/api/v1/profile', [
            '_method' => 'PATCH',
            'avatar' => UploadedFile::fake()->image('first.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertOk();
        $old = $user->fresh()->avatar_path;

        foreach ([UploadedFile::fake()->image('wide.jpg', 400, 200), UploadedFile::fake()->createWithContent('invalid.png', 'not an image')] as $photo) {
            $this->post('/api/v1/profile', ['_method' => 'PATCH', 'avatar' => $photo], ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors('avatar');
            $this->assertSame($old, $user->fresh()->avatar_path);
            Storage::disk('public')->assertExists($old);
        }

        $this->post('/api/v1/profile', [
            '_method' => 'PATCH',
            'avatar' => UploadedFile::fake()->image('replacement.png', 400, 400),
        ], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($user->fresh()->avatar_path);
    }

    public function test_profile_photo_upload_requires_authentication(): void
    {
        $this->post('/api/v1/profile', [
            '_method' => 'PATCH',
            'avatar' => UploadedFile::fake()->image('photo.png', 100, 100),
        ], ['Accept' => 'application/json'])->assertUnauthorized();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_profile_details_save_does_not_claim_a_photo_was_uploaded_or_remove_the_old_one(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->post('/api/v1/profile', [
            '_method' => 'PATCH',
            'avatar' => UploadedFile::fake()->image('photo.png', 100, 100),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.avatar_updated', true);
        $path = $user->fresh()->avatar_path;
        $this->patchJson('/api/v1/profile', ['bio' => 'Updated bio'])
            ->assertOk()->assertJsonPath('data.avatar_updated', false)
            ->assertJsonPath('data.profile.bio', 'Updated bio')
            ->assertJsonPath('data.profile.avatar_url', $user->fresh()->avatarUrl());
        $this->assertSame($path, $user->fresh()->avatar_path);
        Storage::disk('public')->assertExists($path);
    }
}
