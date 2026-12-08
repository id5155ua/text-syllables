<?php

namespace App\Domain\Syllabifier;

enum Language: string
{
    case Ukrainian = 'uk';
    case English = 'en';

    public function label(): string
    {
        return match ($this) {
            self::Ukrainian => 'Українська',
            self::English => 'English',
        };
    }
}
