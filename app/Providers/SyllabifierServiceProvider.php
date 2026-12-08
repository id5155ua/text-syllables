<?php

namespace App\Providers;

use App\Domain\Syllabifier\SyllabifierManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Vanderlee\Syllable\Syllable;

class SyllabifierServiceProvider extends ServiceProvider
{
    /**
     * Register the SyllabifierManager as a singleton.
     */
    public function register(): void
    {
        $this->app->singleton(
            SyllabifierManager::class,
            fn (Application $app): SyllabifierManager => new SyllabifierManager($app),
        );
    }

    /**
     * Configure the vanderlee/syllable cache to live in our storage directory.
     *
     * The package defaults to writing compiled hyphenation patterns into
     * `vendor/vanderlee/syllable/cache/`, which doesn't exist in a fresh
     * Composer install and isn't a sensible writable location anyway.
     */
    public function boot(): void
    {
        $cachePath = storage_path('framework/cache/syllable');

        if (! is_dir($cachePath)) {
            @mkdir($cachePath, 0755, true);
        }

        Syllable::setCacheDir($cachePath);
    }
}
