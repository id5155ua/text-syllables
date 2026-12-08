<?php

namespace App\Models;

use App\Domain\Syllabifier\Language;
use Database\Factories\TextFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'title', 'language', 'source', 'auto_syllabified', 'manual_overrides'])]
class Text extends Model
{
    /** @use HasFactory<TextFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'language' => Language::class,
            'auto_syllabified' => 'array',
            'manual_overrides' => 'array',
        ];
    }

    /**
     * The user who owns this text.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Number of *word* tokens in the cached syllabified text.
     *
     * Computed on the fly from `auto_syllabified` so no schema change is
     * required, and the value always reflects the current content.
     */
    public function wordCount(): int
    {
        $tokens = $this->auto_syllabified['tokens'] ?? [];

        return collect($tokens)
            ->where('type', 'word')
            ->count();
    }

    /**
     * Locale-aware "N word(s)" label, with proper 3-form Ukrainian pluralization.
     *
     * Laravel's `trans_choice` doesn't natively handle Slavic plural rules
     * (which depend on the last digit modulo 100), so we compute the form
     * here and feed the result through the standard translator.
     */
    public function wordCountLabel(): string
    {
        $count = $this->wordCount();

        if (app()->getLocale() === 'uk') {
            $mod10 = $count % 10;
            $mod100 = $count % 100;

            if ($mod10 === 1 && $mod100 !== 11) {
                return "{$count} слово";
            }

            if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
                return "{$count} слова";
            }

            return "{$count} слів";
        }

        return $count === 1 ? "{$count} word" : "{$count} words";
    }
}
