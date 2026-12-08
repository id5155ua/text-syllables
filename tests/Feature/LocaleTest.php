<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_english_when_no_signal_present(): void
    {
        $this->get('/')
            ->assertOk();

        $this->assertSame('en', app()->getLocale());
    }

    public function test_accept_language_header_is_honoured(): void
    {
        $this->withHeaders(['Accept-Language' => 'uk-UA,uk;q=0.9,en;q=0.5'])
            ->get('/')
            ->assertOk();

        $this->assertSame('uk', app()->getLocale());
    }

    public function test_unsupported_accept_language_falls_back_to_default(): void
    {
        $this->withHeaders(['Accept-Language' => 'de-DE,de;q=0.9'])
            ->get('/')
            ->assertOk();

        $this->assertSame('en', app()->getLocale());
    }

    public function test_cookie_takes_precedence_over_accept_language(): void
    {
        $this->withCookie(SetLocale::COOKIE_NAME, 'uk')
            ->withHeaders(['Accept-Language' => 'en'])
            ->get('/')
            ->assertOk();

        $this->assertSame('uk', app()->getLocale());
    }

    public function test_authenticated_user_locale_takes_precedence_over_cookie(): void
    {
        $user = User::factory()->create(['locale' => 'uk']);

        $this->actingAs($user)
            ->withCookie(SetLocale::COOKIE_NAME, 'en')
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertSame('uk', app()->getLocale());
    }

    public function test_switching_locale_persists_for_a_guest_via_cookie(): void
    {
        $response = $this->from(route('home'))
            ->post(route('locale.switch', 'uk'));

        $response->assertRedirect(route('home'));
        $response->assertCookie(SetLocale::COOKIE_NAME, 'uk');
    }

    public function test_switching_locale_persists_for_an_authenticated_user_in_db(): void
    {
        $user = User::factory()->create(['locale' => null]);

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('locale.switch', 'uk'))
            ->assertRedirect(route('dashboard'));

        $this->assertSame('uk', $user->fresh()->locale);
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $this->from(route('home'))
            ->post(route('locale.switch', 'fr'))
            ->assertStatus(422);
    }
}
