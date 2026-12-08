<?php

namespace App\Domain\Syllabifier\Contracts;

use App\Domain\Syllabifier\Dto\SyllabifiedText;

interface Syllabifier
{
    /**
     * Break a piece of text into tokens; words come with a list of syllables,
     * whitespace and punctuation are preserved verbatim.
     */
    public function syllabify(string $text): SyllabifiedText;
}
