<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_verified_user(): void
    {
        $this->artisan('user:create', ['email' => 'kid@example.com', 'name' => 'Kid'])
            ->expectsQuestion('Password', 'secret-Passw0rd!')
            ->assertSuccessful();

        $user = User::where('email', 'kid@example.com')->firstOrFail();

        $this->assertSame('Kid', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secret-Passw0rd!', $user->password));
    }

    public function test_it_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'kid@example.com']);

        $this->artisan('user:create', ['email' => 'kid@example.com', 'name' => 'Kid'])
            ->expectsQuestion('Password', 'secret-Passw0rd!')
            ->assertFailed();

        $this->assertSame(1, User::where('email', 'kid@example.com')->count());
    }
}
