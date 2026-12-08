<?php

namespace App\Domain\Syllabifier\Dto;

/**
 * Immutable representation of text broken into tokens.
 *
 * Each token is either a word (with a list of syllables) or a non-word
 * (whitespace, punctuation, digits, line breaks) preserved verbatim.
 *
 * @phpstan-type WordToken array{type: 'word', text: string, syllables: list<string>}
 * @phpstan-type OtherToken array{type: 'other', text: string}
 * @phpstan-type Token WordToken|OtherToken
 */
final readonly class SyllabifiedText
{
    /**
     * @param  list<Token>  $tokens
     */
    public function __construct(public array $tokens)
    {
        //
    }

    /**
     * Build a SyllabifiedText from a previously persisted array.
     *
     * @param  array{tokens: list<Token>}|list<Token>  $data
     */
    public static function fromArray(array $data): self
    {
        $tokens = array_is_list($data) ? $data : ($data['tokens'] ?? []);

        return new self($tokens);
    }

    /**
     * Serialize for storage in a JSON column.
     *
     * @return array{tokens: list<Token>}
     */
    public function toArray(): array
    {
        return ['tokens' => $this->tokens];
    }

    /**
     * Return only the word tokens, keyed by their original word index.
     *
     * @return array<int, WordToken>
     */
    public function words(): array
    {
        $words = [];
        $wordIndex = 0;
        foreach ($this->tokens as $token) {
            if ($token['type'] === 'word') {
                $words[$wordIndex] = $token;
                $wordIndex++;
            }
        }

        return $words;
    }

    /**
     * Apply per-word manual overrides on top of automatic syllabification.
     *
     * @param  array<int, list<string>>  $overrides  map of word index → syllables list
     */
    public function withOverrides(array $overrides): self
    {
        if ($overrides === []) {
            return $this;
        }

        $tokens = [];
        $wordIndex = 0;
        foreach ($this->tokens as $token) {
            if ($token['type'] === 'word' && isset($overrides[$wordIndex])) {
                $tokens[] = [
                    'type' => 'word',
                    'text' => implode('', $overrides[$wordIndex]),
                    'syllables' => array_values($overrides[$wordIndex]),
                ];
            } else {
                $tokens[] = $token;
            }
            if ($token['type'] === 'word') {
                $wordIndex++;
            }
        }

        return new self($tokens);
    }
}
