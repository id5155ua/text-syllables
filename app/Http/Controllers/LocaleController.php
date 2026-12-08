<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    /**
     * Persist the user's locale preference.
     *
     * - Always sets a long-lived `locale` cookie (works for guests too).
     * - If authenticated, also writes to `users.locale` so the choice follows
     *   the user across devices.
     */
    public function switch(Request $request, string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 422);

        if ($user = $request->user()) {
            $user->update(['locale' => $locale]);
        }

        Cookie::queue(
            Cookie::make(SetLocale::COOKIE_NAME, $locale, 60 * 24 * 365)
        );

        return back();
    }
}
