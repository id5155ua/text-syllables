<?php

namespace App\Domain\Syllabifier;

use App\Domain\Syllabifier\Contracts\Syllabifier;
use Illuminate\Support\Manager;

/**
 * Resolves the appropriate Syllabifier driver for a given Language.
 *
 * Uses Laravel's Manager pattern so adding a new language is a matter of
 * adding a case to {@see Language} and a `create{Code}Driver()` method here.
 */
class SyllabifierManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return Language::Ukrainian->value;
    }

    /**
     * Resolve the driver matching the given language.
     */
    public function for(Language $language): Syllabifier
    {
        /** @var Syllabifier $driver */
        $driver = $this->driver($language->value);

        return $driver;
    }

    protected function createUkDriver(): Syllabifier
    {
        return new UkrainianSyllabifier;
    }

    protected function createEnDriver(): Syllabifier
    {
        return new EnglishSyllabifier;
    }
}
