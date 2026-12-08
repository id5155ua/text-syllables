<?php

namespace Tests\Unit\Domain\Syllabifier;

use App\Domain\Syllabifier\EnglishSyllabifier;
use PHPUnit\Framework\TestCase;

class EnglishSyllabifierTest extends TestCase
{
    public function test_it_breaks_a_multi_syllable_word_into_more_than_one_part(): void
    {
        $syllabifier = new EnglishSyllabifier;

        $result = $syllabifier->syllabify('computer');

        $this->assertCount(1, $result->tokens);
        $syllables = $result->tokens[0]['syllables'];
        $this->assertGreaterThan(1, count($syllables), 'Expected more than one syllable for "computer".');
        $this->assertSame('computer', implode('', $syllables));
    }

    public function test_a_single_syllable_word_stays_intact(): void
    {
        $syllabifier = new EnglishSyllabifier;

        $result = $syllabifier->syllabify('cat');

        $this->assertSame(['cat'], $result->tokens[0]['syllables']);
    }

    public function test_it_tokenizes_a_full_sentence_with_punctuation(): void
    {
        $syllabifier = new EnglishSyllabifier;

        $result = $syllabifier->syllabify('Hello, world!');

        $types = array_column($result->tokens, 'type');
        $texts = array_column($result->tokens, 'text');

        $this->assertSame(['word', 'other', 'word', 'other'], $types);
        $this->assertSame(['Hello', ', ', 'world', '!'], $texts);
    }

    public function test_concatenating_syllables_yields_the_original_word(): void
    {
        $syllabifier = new EnglishSyllabifier;

        $words = ['hello', 'computer', 'syllable', 'wonderful', 'programming'];

        foreach ($words as $word) {
            $tokens = $syllabifier->syllabify($word)->tokens;
            $reconstructed = implode('', $tokens[0]['syllables']);
            $this->assertSame($word, $reconstructed, "Reconstruction failed for: {$word}");
        }
    }
}
