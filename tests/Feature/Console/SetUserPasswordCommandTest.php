<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

class SetUserPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string NEW_PASSWORD = 'new-Secret-Passw0rd!';

    public function test_it_changes_the_password(): void
    {
        $user = User::factory()->create(['password' => 'old-Secret-Passw0rd!']);

        $this->artisan('user:password', ['email' => $user->email])
            ->expectsQuestion('Password', self::NEW_PASSWORD)
            ->expectsQuestion('Confirm password', self::NEW_PASSWORD)
            ->assertSuccessful();

        $user->refresh();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertFalse(Hash::check('old-Secret-Passw0rd!', $user->password));
    }

    public function test_it_fails_for_an_unknown_email_without_asking_for_a_password(): void
    {
        $this->artisan('user:password', ['email' => 'nobody@example.com'])
            ->expectsOutputToContain('not found')
            ->assertFailed();
    }

    public function test_it_rejects_a_mismatched_confirmation(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;

        $this->artisan('user:password', ['email' => $user->email])
            ->expectsQuestion('Password', self::NEW_PASSWORD)
            ->expectsQuestion('Confirm password', self::NEW_PASSWORD.'x')
            ->assertFailed();

        $this->assertSame($oldHash, $user->refresh()->password);
    }

    public function test_it_rejects_a_password_that_breaks_the_default_rules(): void
    {
        Password::defaults(fn (): Password => Password::min(12)->symbols());

        $user = User::factory()->create();
        $oldHash = $user->password;

        $this->artisan('user:password', ['email' => $user->email])
            ->expectsQuestion('Password', 'short1')
            ->expectsQuestion('Confirm password', 'short1')
            ->assertFailed();

        $this->assertSame($oldHash, $user->refresh()->password);
    }

    public function test_it_rotates_the_remember_token_and_closes_only_the_users_sessions(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->create(['remember_token' => 'old-token']);
        $other = User::factory()->create();

        foreach (['s-user-1' => $user, 's-user-2' => $user, 's-other' => $other] as $id => $owner) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $owner->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->getTimestamp(),
            ]);
        }

        $this->artisan('user:password', ['email' => $user->email])
            ->expectsQuestion('Password', self::NEW_PASSWORD)
            ->expectsQuestion('Confirm password', self::NEW_PASSWORD)
            ->expectsOutputToContain('Sessions closed: 2.')
            ->assertSuccessful();

        $this->assertNotSame('old-token', $user->refresh()->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
    }
}
