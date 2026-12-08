<?php

namespace Tests\Feature;

use App\Domain\Syllabifier\EnglishSyllabifier;
use App\Domain\Syllabifier\Language;
use App\Domain\Syllabifier\SyllabifierManager;
use App\Domain\Syllabifier\UkrainianSyllabifier;
use Tests\TestCase;

class SyllabifierManagerTest extends TestCase
{
    public function test_it_resolves_the_ukrainian_driver(): void
    {
        $manager = $this->app->make(SyllabifierManager::class);

        $this->assertInstanceOf(UkrainianSyllabifier::class, $manager->for(Language::Ukrainian));
    }

    public function test_it_resolves_the_english_driver(): void
    {
        $manager = $this->app->make(SyllabifierManager::class);

        $this->assertInstanceOf(EnglishSyllabifier::class, $manager->for(Language::English));
    }

    public function test_drivers_are_cached(): void
    {
        $manager = $this->app->make(SyllabifierManager::class);

        $this->assertSame(
            $manager->for(Language::Ukrainian),
            $manager->for(Language::Ukrainian),
        );
    }
}
