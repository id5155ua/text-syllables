<?php

namespace App\Domain\Syllabifier;

use App\Domain\Syllabifier\Contracts\Syllabifier;
use App\Domain\Syllabifier\Dto\SyllabifiedText;

/**
 * Rule-based Ukrainian syllabifier following the school orthographic
 * conventions (used for end-of-line hyphenation and primary-grade reading):
 *
 *  - the number of syllables equals the number of vowels;
 *  - a single consonant between vowels joins the next syllable (V|CV);
 *  - two or more consonants split after the first consonant (VC|CV…);
 *  - the digraphs ДЖ / ДЗ are never split apart;
 *  - the soft sign Ь and the apostrophe (', ’, ʼ) stay attached to the
 *    preceding consonant;
 *  - the algorithm is case-preserving.
 */
final class UkrainianSyllabifier implements Syllabifier
{
    /** @var list<string> */
    private const VOWELS = ['а', 'е', 'є', 'и', 'і', 'ї', 'о', 'у', 'ю', 'я'];

    /** @var list<string> Characters that attach to the preceding consonant. */
    private const SOFT_MARKS = ['ь', "'", "\u{2019}", "\u{02BC}"];

    public function syllabify(string $text): SyllabifiedText
    {
        $tokens = [];

        // Word = sequence of Unicode letters plus apostrophes; everything else
        // is preserved verbatim as an "other" token.
        $pattern = "/([\p{L}'\x{2019}\x{02BC}]+)|([^\p{L}'\x{2019}\x{02BC}]+)/u";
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
     * Break a single word into syllables.
     *
     * @return list<string>
     */
    private function splitWord(string $word): array
    {
        $chars = mb_str_split($word);
        $lower = mb_str_split(mb_strtolower($word));
        $count = count($chars);

        $vowelPositions = [];
        for ($i = 0; $i < $count; $i++) {
            if (in_array($lower[$i], self::VOWELS, true)) {
                $vowelPositions[] = $i;
            }
        }

        if (count($vowelPositions) <= 1) {
            return [$word];
        }

        $syllables = [];
        $start = 0;

        for ($i = 0, $n = count($vowelPositions) - 1; $i < $n; $i++) {
            $v1 = $vowelPositions[$i];
            $v2 = $vowelPositions[$i + 1];

            $split = $this->findSplit($lower, $v1, $v2);

            $syllables[] = implode('', array_slice($chars, $start, $split - $start));
            $start = $split;
        }

        $syllables[] = implode('', array_slice($chars, $start));

        return $syllables;
    }

    /**
     * Decide where to split between two consecutive vowel positions.
     *
     * @param  list<string>  $lower  the word's characters, lowercased
     */
    private function findSplit(array $lower, int $v1, int $v2): int
    {
        $realConsonants = [];
        for ($j = $v1 + 1; $j < $v2; $j++) {
            if (! $this->isSoftMark($lower[$j])) {
                $realConsonants[] = $j;
            }
        }

        $count = count($realConsonants);

        if ($count === 0) {
            return $v1 + 1;
        }

        if ($count === 1) {
            // V | C V — the consonant starts the next syllable.
            return $realConsonants[0];
        }

        $firstReal = $realConsonants[0];
        $secondReal = $realConsonants[1];

        // ДЖ / ДЗ digraph — never split; keep both with the next syllable.
        if ($lower[$firstReal] === 'д'
            && ($lower[$secondReal] === 'ж' || $lower[$secondReal] === 'з')) {
            return $firstReal;
        }

        // Default: VC | C…V — split after the first consonant, dragging any
        // trailing soft mark (ь, apostrophe) along with it.
        $split = $firstReal + 1;
        while ($split < $v2 && $this->isSoftMark($lower[$split])) {
            $split++;
        }

        return $split;
    }

    private function isSoftMark(string $char): bool
    {
        return in_array($char, self::SOFT_MARKS, true);
    }
}
