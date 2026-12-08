<?php

use App\Domain\Syllabifier\Dto\SyllabifiedText;
use App\Models\Text;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Edit syllables')] class extends Component {
    public Text $text;

    public function mount(Text $text): void
    {
        $this->authorize('update', $text);

        $this->text = $text;
    }

    /**
     * Build the editor state: a flat list of tokens where each word carries
     * its characters and the positions of current syllable breaks.
     *
     * Break position `k` means: split happens between chars[k-1] and chars[k].
     *
     * @return list<array{
     *     type: 'word',
     *     wordIndex: int,
     *     chars: list<string>,
     *     breaks: list<int>,
     * }|array{
     *     type: 'other',
     *     text: string,
     * }>
     */
    #[Computed]
    public function initialTokens(): array
    {
        $auto = SyllabifiedText::fromArray($this->text->auto_syllabified ?? []);
        $current = $auto->withOverrides($this->text->manual_overrides ?? []);

        $tokens = [];
        $wordIndex = 0;
        foreach ($current->tokens as $token) {
            if ($token['type'] === 'word') {
                $chars = mb_str_split($token['text']);
                $breaks = [];
                $cursor = 0;
                $syllables = $token['syllables'];
                $last = count($syllables) - 1;
                for ($i = 0; $i < $last; $i++) {
                    $cursor += mb_strlen($syllables[$i]);
                    $breaks[] = $cursor;
                }
                $tokens[] = [
                    'type' => 'word',
                    'wordIndex' => $wordIndex,
                    'chars' => $chars,
                    'breaks' => $breaks,
                ];
                $wordIndex++;
            } else {
                $tokens[] = [
                    'type' => 'other',
                    'text' => $token['text'],
                ];
            }
        }

        return $tokens;
    }

    /**
     * Persist the user's manual syllable splits.
     *
     * Only words whose split differs from the automatic version are stored
     * as overrides; everything else falls back to the cached auto split.
     *
     * @param  array<int|string, array<int, string>>  $overrides
     */
    public function save(array $overrides): void
    {
        $auto = SyllabifiedText::fromArray($this->text->auto_syllabified ?? []);
        $autoWords = $auto->words();

        $diff = [];
        foreach ($overrides as $wordIndex => $syllables) {
            $wordIndex = (int) $wordIndex;
            if (! isset($autoWords[$wordIndex])) {
                continue;
            }
            $syllables = array_values(array_filter($syllables, fn ($s): bool => $s !== ''));
            if ($syllables === $autoWords[$wordIndex]['syllables']) {
                continue;
            }
            $diff[$wordIndex] = $syllables;
        }

        $this->text->update([
            'manual_overrides' => $diff === [] ? null : $diff,
        ]);

        Flux::toast(variant: 'success', text: __('Syllables saved.'));

        $this->redirectRoute('texts.show', $this->text, navigate: true);
    }

    /**
     * Drop all manual edits for this text.
     */
    public function resetToAuto(): void
    {
        $this->text->update(['manual_overrides' => null]);

        Flux::toast(text: __('Reset to automatic syllables.'));

        $this->redirectRoute('texts.edit', $this->text, navigate: true);
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6 2xl:max-w-4xl 2xl:gap-8">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <flux:heading size="xl" class="truncate">{{ $text->title }}</flux:heading>
                <flux:text class="mt-1">
                    {{ __('Click any separator to toggle a syllable break.') }}
                </flux:text>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <flux:button :href="route('texts.show', $text)" variant="ghost" icon="arrow-left" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>
            </div>
        </div>

        <div
            x-data="syllableEditor({
                initialTokens: @js($this->initialTokens),
                labels: @js([
                    'removeBreak' => __('Remove syllable break'),
                    'addBreak' => __('Add syllable break'),
                ]),
            })"
            class="flex flex-col gap-4"
        >
            <div class="rounded-xl border border-zinc-200 bg-white p-6 text-3xl leading-loose dark:border-zinc-700 dark:bg-zinc-900 2xl:p-12 2xl:text-4xl">
                <template x-for="(token, tIdx) in tokens" :key="tIdx">
                    <span>
                        <template x-if="token.type === 'word'">
                            <span class="mx-2 my-2 inline-flex items-baseline">
                                <template x-for="(char, cIdx) in token.chars" :key="cIdx">
                                    <span class="inline-flex items-baseline">
                                        <span x-text="char" class="font-medium"></span>
                                        {{-- POLISH #1: tooltip "Click to add/remove a break" on hover.
                                             Source: alpinejs.dev/components → Tooltip.
                                             See POLISHING.md. --}}
                                        <template x-if="cIdx < token.chars.length - 1">
                                            <button
                                                type="button"
                                                @click="toggleBreak(tIdx, cIdx + 1)"
                                                class="inline-flex min-h-[2.5rem] min-w-[1.75rem] cursor-pointer items-center justify-center rounded text-2xl transition-colors select-none"
                                                :class="token.breaks.includes(cIdx + 1)
                                                    ? 'font-bold text-emerald-600 dark:text-emerald-400'
                                                    : 'text-zinc-300 hover:bg-zinc-100 hover:text-zinc-700 dark:text-zinc-600 dark:hover:bg-zinc-800 dark:hover:text-zinc-300'"
                                                :aria-pressed="token.breaks.includes(cIdx + 1)"
                                                :aria-label="token.breaks.includes(cIdx + 1)
                                                    ? labels.removeBreak
                                                    : labels.addBreak"
                                            >
                                                <span x-text="token.breaks.includes(cIdx + 1) ? '—' : '|'"></span>
                                            </button>
                                        </template>
                                    </span>
                                </template>
                            </span>
                        </template>
                        <template x-if="token.type !== 'word'">
                            <span x-text="token.text" class="whitespace-pre-wrap"></span>
                        </template>
                    </span>
                </template>
            </div>

            <div class="flex items-center justify-between">
                <flux:button
                    type="button"
                    variant="ghost"
                    icon="arrow-uturn-left"
                    x-on:click="$wire.resetToAuto()"
                    wire:confirm="{{ __('Reset all manual edits?') }}"
                >
                    {{ __('Reset to automatic') }}
                </flux:button>

                <flux:button
                    type="button"
                    variant="primary"
                    x-on:click="$wire.save(buildOverrides())"
                >
                    {{ __('Save') }}
                </flux:button>
            </div>
        </div>

        <script>
            function syllableEditor({ initialTokens, labels }) {
                return {
                    tokens: initialTokens,
                    labels,

                    toggleBreak(tokenIndex, position) {
                        const word = this.tokens[tokenIndex];
                        const idx = word.breaks.indexOf(position);
                        if (idx === -1) {
                            word.breaks.push(position);
                            word.breaks.sort((a, b) => a - b);
                        } else {
                            word.breaks.splice(idx, 1);
                        }
                    },

                    buildOverrides() {
                        const overrides = {};
                        for (const token of this.tokens) {
                            if (token.type !== 'word') continue;
                            overrides[token.wordIndex] = this.toSyllables(token.chars, token.breaks);
                        }
                        return overrides;
                    },

                    toSyllables(chars, breaks) {
                        const sorted = [...breaks].sort((a, b) => a - b);
                        const out = [];
                        let prev = 0;
                        for (const b of sorted) {
                            out.push(chars.slice(prev, b).join(''));
                            prev = b;
                        }
                        out.push(chars.slice(prev).join(''));
                        return out;
                    },
                };
            }
    </script>
</div>
