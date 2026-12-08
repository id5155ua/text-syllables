<?php

namespace Tests\Unit\Domain\Syllabifier;

use App\Domain\Syllabifier\Dto\SyllabifiedText;
use PHPUnit\Framework\TestCase;

class SyllabifiedTextTest extends TestCase
{
    public function test_to_array_and_from_array_round_trip(): void
    {
        $original = new SyllabifiedText([
            ['type' => 'word', 'text' => 'мама', 'syllables' => ['ма', 'ма']],
            ['type' => 'other', 'text' => ' '],
            ['type' => 'word', 'text' => 'мила', 'syllables' => ['ми', 'ла']],
        ]);

        $restored = SyllabifiedText::fromArray($original->toArray());

        $this->assertSame($original->tokens, $restored->tokens);
    }

    public function test_with_overrides_replaces_only_targeted_words(): void
    {
        $base = new SyllabifiedText([
            ['type' => 'word', 'text' => 'казка', 'syllables' => ['ка', 'зка']],
            ['type' => 'other', 'text' => ' '],
            ['type' => 'word', 'text' => 'мама', 'syllables' => ['ма', 'ма']],
        ]);

        $overridden = $base->withOverrides([
            0 => ['каз', 'ка'],
        ]);

        $this->assertSame(['каз', 'ка'], $overridden->tokens[0]['syllables']);
        $this->assertSame('казка', $overridden->tokens[0]['text']);
        $this->assertSame(['ма', 'ма'], $overridden->tokens[2]['syllables']);
    }

    public function test_with_overrides_is_a_noop_when_empty(): void
    {
        $base = new SyllabifiedText([
            ['type' => 'word', 'text' => 'мама', 'syllables' => ['ма', 'ма']],
        ]);

        $this->assertSame($base, $base->withOverrides([]));
    }
}
