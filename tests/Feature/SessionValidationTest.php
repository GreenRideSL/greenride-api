<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SessionValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    }

    public function test_protected_screens_reject_missing_invalid_expired_and_revoked_tokens(): void
    {
        $user = User::factory()->create();
        $valid = $user->createToken('session-check');
        $this->withToken($valid->plainTextToken)->getJson('/api/v1/auth/me')->assertOk();
        $valid->accessToken->delete();
        $expired = $user->createToken('expired', ['*'], now()->subMinute());

        foreach ([null, '999999|invalid', $expired->plainTextToken, $valid->plainTextToken] as $token) {
            foreach (['auth/me', 'dashboard', 'rides', 'goals', 'my-shop', 'rental-shops', 'rental-bikes'] as $path) {
                $this->app['auth']->forgetGuards();
                $this->withHeader('Authorization', $token === null ? '' : 'Bearer '.$token)
                    ->getJson('/api/v1/'.$path)->assertUnauthorized();
            }
        }
    }
}
