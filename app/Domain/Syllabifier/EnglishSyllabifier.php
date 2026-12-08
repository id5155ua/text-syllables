<?php

namespace App\Domain\Syllabifier;

use App\Domain\Syllabifier\Contracts\Syllabifier;
use App\Domain\Syllabifier\Dto\SyllabifiedText;
use Vanderlee\Syllable\Syllable;

/**
 * English syllabifier backed by the vanderlee/syllable package, which uses
 * the Liang TeX hyphenation patterns. Reasonably accurate for school texts.
 */
final class EnglishSyllabifier implements Syllabifier
{
    private readonly Syllable $engine;

    public function __construct(?Syllable $engine = null)
    {
        $this->engine = $engine ?? new Syllable('en-us');
    }

    public function syllabify(string $text): SyllabifiedText
    {
        $tokens = [];

        $pattern = "/([\p{L}']+)|([^\p{L}']+)/u";
        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $word = $match[1] ?? '';
            $other = $match[2] ?? '';

            if ($word !== '') {
                $tokens[] = [
                    'type' => 'word',
                    'text' => $word,
                    'syllables' => $this->splitWord($word),
                ];
            } elseif ($other !== '') {
                $tokens[] = [
                    'type' => 'other',
                    'text' => $other,
                ];
            }
        }

        return new SyllabifiedText($tokens);
    }

    /**
     * @return list<string>
     */
    private function splitWord(string $word): array
    {
        $parts = $this->engine->splitWord($word);

        // The library returns an empty array for non-hyphenatable input; fall
        // back to the whole word so we never emit an empty syllable list.
        if ($parts === []) {
            return [$word];
        }

        return array_values(array_filter($parts, fn (string $p): bool => $p !== ''));
    }
}
