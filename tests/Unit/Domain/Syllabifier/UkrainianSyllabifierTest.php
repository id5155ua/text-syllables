<?php

namespace Tests\Unit\Domain\Syllabifier;

use App\Domain\Syllabifier\UkrainianSyllabifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UkrainianSyllabifierTest extends TestCase
{
    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('wordsProvider')]
    public function test_it_breaks_individual_words_into_expected_syllables(string $word, array $expected): void
    {
        $syllabifier = new UkrainianSyllabifier;

        $result = $syllabifier->syllabify($word);

        $this->assertCount(1, $result->tokens, 'Single-word input should produce a single word token.');
        $this->assertSame('word', $result->tokens[0]['type']);
        $this->assertSame($expected, $result->tokens[0]['syllables']);
    }

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function wordsProvider(): array
    {
        return [
            // Single-vowel words → one syllable.
            'кіт (single syllable)' => ['кіт', ['кіт']],
            'рік (single syllable)' => ['рік', ['рік']],
            'день (single syllable with ь)' => ['день', ['день']],

            // Two consonants between vowels → VC|CV (school rule).
            'мама (V|CV)' => ['мама', ['ма', 'ма']],
            'казка (VC|CV)' => ['казка', ['каз', 'ка']],
            'парта (VC|CV)' => ['парта', ['пар', 'та']],
            'лампа (VC|CV)' => ['лампа', ['лам', 'па']],

            // ДЖ / ДЗ digraphs must stay together.
            'раджу (digraph дж)' => ['раджу', ['ра', 'джу']],
            'ходжу (digraph дж)' => ['ходжу', ['хо', 'джу']],

            // Soft sign ь stays attached to its consonant.
            'льон (single syllable with ь)' => ['льон', ['льон']],
            'мальовничий (ь stays with preceding consonant)' => [
                'мальовничий',
                ['ма', 'льов', 'ни', 'чий'],
            ],

            // Apostrophe stays with the preceding consonant.
            "сім'я (apostrophe)" => ["сім'я", ['сі', "м'я"]],

            // Multi-syllable words with simple V|CV rule.
            'голова (three open syllables)' => ['голова', ['го', 'ло', 'ва']],
            'молоко' => ['молоко', ['мо', 'ло', 'ко']],
        ];
    }

    public function test_it_preserves_case(): void
    {
        $syllabifier = new UkrainianSyllabifier;

        $result = $syllabifier->syllabify('Мама');

        $this->assertSame(['Ма', 'ма'], $result->tokens[0]['syllables']);
    }

    public function test_it_tokenizes_punctuation_and_spaces_as_other(): void
    {
        $syllabifier = new UkrainianSyllabifier;

        $result = $syllabifier->syllabify('Мама мила раму.');

        $types = array_column($result->tokens, 'type');

        $this->assertSame(['word', 'other', 'word', 'other', 'word', 'other'], $types);
        $this->assertSame(['Ма', 'ма'], $result->tokens[0]['syllables']);
        $this->assertSame(' ', $result->tokens[1]['text']);
        $this->assertSame('.', $result->tokens[5]['text']);
    }

    public function test_concatenating_syllables_yields_the_original_word(): void
    {
        $syllabifier = new UkrainianSyllabifier;

        $words = ['мальовничий', 'казка', 'раджу', "сім'я", 'молоко', 'парта'];

        foreach ($words as $word) {
            $tokens = $syllabifier->syllabify($word)->tokens;
            $reconstructed = implode('', $tokens[0]['syllables']);
            $this->assertSame($word, $reconstructed, "Reconstruction failed for: {$word}");
        }
    }
}
