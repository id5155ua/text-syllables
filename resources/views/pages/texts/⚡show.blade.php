<?php

use App\Domain\Syllabifier\Dto\SyllabifiedText;
use App\Models\Text;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Read text')] class extends Component {
    public Text $text;

    public function mount(Text $text): void
    {
        $this->authorize('view', $text);

        $this->text = $text;
    }

    /**
     * Flat list of tokens (auto + overrides applied) ready for Alpine.
     *
     * @return array<int, array{type: string, text?: string, syllables?: array<int, string>}>
     */
    #[Computed]
    public function tokensForAlpine(): array
    {
        $auto = SyllabifiedText::fromArray($this->text->auto_syllabified ?? []);

        return $auto->withOverrides($this->text->manual_overrides ?? [])->tokens;
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6 2xl:max-w-4xl 2xl:gap-8">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <flux:heading size="xl" class="truncate">{{ $text->title }}</flux:heading>
            <flux:text class="mt-1">
                {{ $text->language->label() }} · {{ $text->wordCountLabel() }}
            </flux:text>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <flux:button :href="route('texts.index')" variant="ghost" icon="arrow-left" wire:navigate>
                {{ __('Back') }}
            </flux:button>
            <flux:button :href="route('texts.edit', $text)" variant="primary" icon="pencil-square" wire:navigate>
                {{ __('Edit syllables') }}
            </flux:button>
        </div>
    </div>

    <div
        x-data="reader({
            tokens: @js($this->tokensForAlpine),
            textId: @js($text->id),
            source: @js($text->source),
            language: @js($text->language->value === 'uk' ? 'uk-UA' : 'en-US'),
            labels: @js([
                'fullscreen' => __('Fullscreen'),
                'exitFullscreen' => __('Exit fullscreen'),
                'readPage' => __('Read aloud'),
                'stopReading' => __('Stop'),
            ]),
        })"
        @keydown.window.right.prevent="nextPage()"
        @keydown.window.left.prevent="prevPage()"
        @keydown.window.up.prevent="increaseFont()"
        @keydown.window.down.prevent="decreaseFont()"
        class="flex flex-col gap-4"
    >
        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900 2xl:p-4">
            {{-- Font size --}}
            <div class="flex items-center gap-2">
                <flux:text class="text-sm">{{ __('Font') }}</flux:text>
                <div class="inline-flex overflow-hidden rounded-md border border-zinc-200 dark:border-zinc-700">
                    <template x-for="(size, idx) in fontSizes" :key="idx">
                        <button
                            type="button"
                            @click="setFontIndex(idx)"
                            :aria-pressed="fontIndex === idx"
                            class="min-h-[2rem] cursor-pointer px-3 py-1 text-sm transition-colors
                                bg-white text-zinc-700 hover:bg-zinc-100
                                aria-pressed:bg-zinc-900 aria-pressed:text-white aria-pressed:hover:bg-zinc-900
                                dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-700
                                dark:aria-pressed:bg-zinc-100 dark:aria-pressed:text-zinc-900 dark:aria-pressed:hover:bg-zinc-100"
                            x-text="size.label"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Page size --}}
            <div class="flex items-center gap-2">
                <flux:text class="text-sm">{{ __('Page') }}</flux:text>
                <div class="inline-flex overflow-hidden rounded-md border border-zinc-200 dark:border-zinc-700">
                    <template x-for="(size, idx) in pageSizes" :key="idx">
                        <button
                            type="button"
                            @click="setPageSize(size.words)"
                            :aria-pressed="wordsPerPage === size.words"
                            class="min-h-[2rem] cursor-pointer px-3 py-1 text-sm transition-colors
                                bg-white text-zinc-700 hover:bg-zinc-100
                                aria-pressed:bg-zinc-900 aria-pressed:text-white aria-pressed:hover:bg-zinc-900
                                dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-700
                                dark:aria-pressed:bg-zinc-100 dark:aria-pressed:text-zinc-900 dark:aria-pressed:hover:bg-zinc-100"
                            x-text="size.label"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Original toggle --}}
            <label class="flex cursor-pointer items-center gap-2">
                <input type="checkbox" x-model="showOriginal" class="size-4 rounded">
                <flux:text class="text-sm">{{ __('Original') }}</flux:text>
            </label>

            {{-- Book mode toggle — only on wide screens with a fine pointer
                 (mouse/trackpad). Hidden on tablets and narrow screens. --}}
            <template x-if="supportsBookMode">
                <label class="flex cursor-pointer items-center gap-2">
                    <input type="checkbox" x-model="bookMode" @change="onBookModeChange()" class="size-4 rounded">
                    <flux:text class="text-sm">{{ __('Book mode') }}</flux:text>
                </label>
            </template>

            {{-- Speech speed --}}
            <div class="flex items-center gap-2">
                <flux:text class="text-sm">{{ __('Speed') }}</flux:text>
                <div class="inline-flex overflow-hidden rounded-md border border-zinc-200 dark:border-zinc-700">
                    <template x-for="(rate, idx) in speechRates" :key="idx">
                        <button
                            type="button"
                            @click="setSpeechRate(rate.value)"
                            :aria-pressed="speechRate === rate.value"
                            class="min-h-[2rem] cursor-pointer px-3 py-1 text-sm transition-colors
                                bg-white text-zinc-700 hover:bg-zinc-100
                                aria-pressed:bg-zinc-900 aria-pressed:text-white aria-pressed:hover:bg-zinc-900
                                dark:bg-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-700
                                dark:aria-pressed:bg-zinc-100 dark:aria-pressed:text-zinc-900 dark:aria-pressed:hover:bg-zinc-100"
                            x-text="rate.label"
                        ></button>
                    </template>
                </div>
            </div>

            {{-- Read page / Stop — two Flux buttons toggled with x-show. --}}
            <flux:button
                x-show="!isPlaying"
                type="button"
                size="sm"
                variant="primary"
                icon="play"
                title="{{ __('Read aloud') }}"
                x-on:click="toggleReadPage()"
            >
                <span class="hidden sm:inline">{{ __('Read aloud') }}</span>
            </flux:button>
            <flux:button
                x-show="isPlaying"
                type="button"
                size="sm"
                variant="danger"
                icon="stop"
                title="{{ __('Stop') }}"
                x-on:click="toggleReadPage()"
            >
                <span class="hidden sm:inline">{{ __('Stop') }}</span>
            </flux:button>

            {{-- POLISH #5: Focus mode toggle — add a button next to the switch
                 that hides the sidebar and enlarges the font. See POLISHING.md.
                 The two buttons toggle via x-show — no Blade evaluation of Alpine state. --}}
            <flux:button
                x-show="!isFullscreen"
                type="button"
                size="sm"
                variant="ghost"
                icon="arrows-pointing-out"
                title="{{ __('Fullscreen') }}"
                x-on:click="toggleFullscreen()"
            >
                <span class="hidden sm:inline">{{ __('Fullscreen') }}</span>
            </flux:button>
            <flux:button
                x-show="isFullscreen"
                type="button"
                size="sm"
                variant="ghost"
                icon="arrows-pointing-in"
                title="{{ __('Exit fullscreen') }}"
                x-on:click="toggleFullscreen()"
            >
                <span class="hidden sm:inline">{{ __('Exit') }}</span>
            </flux:button>
        </div>

        {{-- Reading area --}}
        <article
            x-ref="article"
            :class="isFullscreen ? 'fixed inset-0 z-50 overflow-auto p-8 sm:p-12 md:p-16 2xl:p-24' : 'p-6 2xl:p-12'"
            :style="`font-size: ${currentFontSize}`"
            class="rounded-xl border border-zinc-200 bg-white leading-loose dark:border-zinc-700 dark:bg-zinc-900"
            data-test="reading-area"
        >
            <div :class="bookMode && hasSecondPage ? 'grid grid-cols-1 gap-8 2xl:grid-cols-2 2xl:gap-12' : ''">
                {{-- Column A (always rendered) --}}
                <div class="min-w-0">
                    <template x-for="(token, idx) in currentPageTokens" :key="`a${idx}`">
                        <span>
                            {{-- Syllabified word --}}
                            <template x-if="token.type === 'word' && !showOriginal">
                                <span class="mx-[0.6em] inline-flex flex-wrap items-baseline">
                                    <template x-for="(syl, sIdx) in token.syllables" :key="sIdx">
                                        <span class="inline-flex items-baseline">
                                            <template x-if="sIdx > 0">
                                                <span class="select-none text-[0.85em] text-zinc-400" aria-hidden="true">—</span>
                                            </template>
                                            <button
                                                type="button"
                                                @click="speakSyllable(currentPage, idx, sIdx)"
                                                :data-highlighted="isHighlighted(currentPage, idx, sIdx)"
                                                class="cursor-pointer rounded px-0.5 font-medium transition-colors
                                                    hover:bg-zinc-200 dark:hover:bg-zinc-100 dark:hover:text-zinc-900
                                                    data-[highlighted=true]:bg-yellow-200 data-[highlighted=true]:hover:bg-yellow-200
                                                    dark:data-[highlighted=true]:bg-yellow-600 dark:data-[highlighted=true]:text-zinc-900 dark:data-[highlighted=true]:hover:bg-yellow-600 dark:data-[highlighted=true]:hover:text-zinc-900"
                                                x-text="syl"
                                            ></button>
                                        </span>
                                    </template>
                                </span>
                            </template>
                            {{-- Original word (plain text) --}}
                            <template x-if="token.type === 'word' && showOriginal">
                                <span class="font-medium" x-text="token.text"></span>
                            </template>
                            {{-- Whitespace / punctuation --}}
                            <template x-if="token.type !== 'word'">
                                <span class="whitespace-pre-wrap" x-text="token.text"></span>
                            </template>
                        </span>
                    </template>
                </div>

                {{-- Column B (book mode + has next page) --}}
                <template x-if="bookMode && hasSecondPage">
                    <div class="min-w-0 border-t border-dashed border-zinc-200 pt-6 dark:border-zinc-700 2xl:border-t-0 2xl:border-l 2xl:pt-0 2xl:pl-12">
                        <template x-for="(token, idx) in secondPageTokens" :key="`b${idx}`">
                            <span>
                                <template x-if="token.type === 'word' && !showOriginal">
                                    <span class="mx-[0.6em] inline-flex flex-wrap items-baseline">
                                        <template x-for="(syl, sIdx) in token.syllables" :key="sIdx">
                                            <span class="inline-flex items-baseline">
                                                <template x-if="sIdx > 0">
                                                    <span class="select-none text-[0.85em] text-zinc-400" aria-hidden="true">—</span>
                                                </template>
                                                <button
                                                    type="button"
                                                    @click="speakSyllable(currentPage + 1, idx, sIdx)"
                                                    :data-highlighted="isHighlighted(currentPage + 1, idx, sIdx)"
                                                    class="cursor-pointer rounded px-0.5 font-medium transition-colors
                                                        hover:bg-zinc-200 dark:hover:bg-zinc-100 dark:hover:text-zinc-900
                                                        data-[highlighted=true]:bg-yellow-200 data-[highlighted=true]:hover:bg-yellow-200
                                                        dark:data-[highlighted=true]:bg-yellow-600 dark:data-[highlighted=true]:text-zinc-900 dark:data-[highlighted=true]:hover:bg-yellow-600 dark:data-[highlighted=true]:hover:text-zinc-900"
                                                    x-text="syl"
                                                ></button>
                                            </span>
                                        </template>
                                    </span>
                                </template>
                                <template x-if="token.type === 'word' && showOriginal">
                                    <span class="font-medium" x-text="token.text"></span>
                                </template>
                                <template x-if="token.type !== 'word'">
                                    <span class="whitespace-pre-wrap" x-text="token.text"></span>
                                </template>
                            </span>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Pagination inside the article so it stays visible in fullscreen --}}
            <div class="mt-8 flex items-center justify-between border-t border-zinc-200 pt-4 text-base dark:border-zinc-700">
                <button
                    type="button"
                    @click="prevPage()"
                    :disabled="currentPage === 0"
                    class="inline-flex min-h-[2.5rem] cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-zinc-700 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-30 dark:text-zinc-300 dark:hover:bg-zinc-800"
                >
                    <flux:icon.arrow-left variant="micro" />
                    <span>{{ __('Previous') }}</span>
                </button>

                <flux:text class="text-base" x-text="pageLabel"></flux:text>

                <button
                    type="button"
                    @click="nextPage()"
                    :disabled="!hasNext"
                    class="inline-flex min-h-[2.5rem] cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-zinc-700 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-30 dark:text-zinc-300 dark:hover:bg-zinc-800"
                >
                    <span>{{ __('Next') }}</span>
                    <flux:icon.arrow-right variant="micro" />
                </button>
            </div>
        </article>

        {{-- Keyboard hint --}}
        <flux:text class="text-center text-xs">
            {{ __('Keyboard:') }}
            <kbd class="rounded border border-zinc-200 px-1 py-0.5 text-[0.7rem] dark:border-zinc-700">←</kbd>
            <kbd class="rounded border border-zinc-200 px-1 py-0.5 text-[0.7rem] dark:border-zinc-700">→</kbd>
            {{ __('pages') }}
            ·
            <kbd class="rounded border border-zinc-200 px-1 py-0.5 text-[0.7rem] dark:border-zinc-700">↑</kbd>
            <kbd class="rounded border border-zinc-200 px-1 py-0.5 text-[0.7rem] dark:border-zinc-700">↓</kbd>
            {{ __('font size') }}
            ·
            <kbd class="rounded border border-zinc-200 px-1 py-0.5 text-[0.7rem] dark:border-zinc-700">Esc</kbd>
            {{ __('exit fullscreen') }}
        </flux:text>
    </div>

    <script>
        function reader({ tokens, textId, source, labels, language }) {
            const storageKey = `text:${textId}:reader`;
            const stored = (() => {
                try {
                    return JSON.parse(localStorage.getItem(storageKey) || '{}');
                } catch (e) {
                    return {};
                }
            })();

            // Book mode requires both a wide viewport AND a fine pointer
            // (mouse/trackpad). Tablets register as coarse pointers and are
            // excluded automatically.
            const bookModeMq = window.matchMedia('(min-width: 1536px) and (pointer: fine)');

            return {
                tokens,
                source,
                labels,
                language,

                showOriginal: false,
                isFullscreen: false,

                supportsBookMode: bookModeMq.matches,
                bookMode: (stored.bookMode ?? false) && bookModeMq.matches,

                // TTS state
                highlighted: null, // { page, idx, sIdx } or { page, idx, sIdx: null } for whole word
                isPlaying: false,
                speechRates: [
                    { label: 'Slow', value: 0.7 },
                    { label: 'Normal', value: 1.0 },
                    { label: 'Fast', value: 1.3 },
                ],
                speechRate: stored.speechRate ?? 1.0,

                // Font presets — inline CSS sizes to bypass Tailwind v4 JIT
                // (the scanner can't see dynamically-applied class names).
                fontSizes: [
                    { label: 'S', size: '1.125rem' },   // 18px
                    { label: 'M', size: '1.5rem' },     // 24px
                    { label: 'L', size: '1.875rem' },   // 30px
                    { label: 'XL', size: '3rem' },      // 48px
                ],

                // Page presets — soft cap by words, snap to sentence end.
                pageSizes: [
                    { label: 'S', words: 50 },
                    { label: 'M', words: 80 },
                    { label: 'L', words: 120 },
                ],

                // Defaults respect stored prefs, else use S page / M font, L font on 2K+.
                fontIndex: stored.fontIndex ?? (window.innerWidth >= 1536 ? 2 : 1),
                wordsPerPage: stored.wordsPerPage ?? 50,
                currentPage: stored.currentPage ?? 0,

                init() {
                    document.addEventListener('fullscreenchange', () => {
                        this.isFullscreen = !!document.fullscreenElement;
                    });

                    bookModeMq.addEventListener('change', (e) => {
                        this.supportsBookMode = e.matches;
                        if (! e.matches) {
                            this.bookMode = false;
                        }
                    });

                    // Cancel speech on navigation away.
                    window.addEventListener('beforeunload', () => this.stopSpeaking());
                },

                // Words per page lookup. Rows: Font S/M/L/XL. Cols: Page S/M/L.
                // Two tables because book-mode columns are roughly half-width,
                // so the same word count produces a much taller column.
                // Both tables are calibrated so pagination controls stay
                // visible at the bottom of the viewport without scrolling.
                wordsTable: [
                    [60, 90, 120], // Font S  (18px)
                    [30, 45, 60],  // Font M  (24px)
                    [18, 25, 32],  // Font L  (30px)
                    [10, 12, 12],  // Font XL (48px)
                ],
                wordsTableBookMode: [
                    [22, 35, 50],  // Font S
                    [12, 19, 19],  // Font M  — Page L capped at 19 (Font M ceiling)
                    [5, 7, 10],    // Font L
                    [3, 4, 4],     // Font XL — Page L capped at 4 (Font XL ceiling)
                ],

                get effectiveWordsPerPage() {
                    const table = this.bookMode ? this.wordsTableBookMode : this.wordsTable;
                    const row = table[this.fontIndex] ?? table[0];
                    const pageIdx = this.pageSizes.findIndex(s => s.words === this.wordsPerPage);
                    return row[pageIdx >= 0 ? pageIdx : 0] ?? 50;
                },

                get pages() {
                    return this.paginate(this.tokens, this.effectiveWordsPerPage);
                },

                /**
                 * Total number of *word* tokens that come before the current page.
                 * Used as a stable reading-position anchor when re-paginating.
                 */
                get wordOffset() {
                    let count = 0;
                    const pages = this.pages;
                    const limit = Math.min(this.currentPage, pages.length);
                    for (let p = 0; p < limit; p++) {
                        for (const tok of pages[p]) {
                            if (tok.type === 'word') count++;
                        }
                    }
                    return count;
                },

                /** Locate the page that contains the word at the given offset. */
                findPageForOffset(offset) {
                    let acc = 0;
                    const pages = this.pages;
                    for (let p = 0; p < pages.length; p++) {
                        const wordCount = pages[p].reduce(
                            (n, tok) => n + (tok.type === 'word' ? 1 : 0),
                            0,
                        );
                        if (acc + wordCount > offset) return p;
                        acc += wordCount;
                    }
                    return Math.max(0, pages.length - 1);
                },

                get currentPageTokens() {
                    return this.pages[this.currentPage] ?? [];
                },

                get secondPageTokens() {
                    return this.pages[this.currentPage + 1] ?? [];
                },

                get hasSecondPage() {
                    return this.bookMode && (this.currentPage + 1) < this.pages.length;
                },

                get pageStep() {
                    return this.hasSecondPage ? 2 : 1;
                },

                get hasNext() {
                    return this.currentPage + this.pageStep < this.pages.length;
                },

                get pageLabel() {
                    const total = this.pages.length;
                    const first = this.currentPage + 1;
                    if (this.hasSecondPage) {
                        return `${first}-${first + 1} / ${total}`;
                    }
                    return `${first} / ${total}`;
                },

                get currentFontSize() {
                    return this.fontSizes[this.fontIndex].size;
                },

                /**
                 * Break tokens into pages: soft cap at `wordsPerPage` snapping to the
                 * next sentence-ending punctuation; hard cap at 1.5× to avoid run-ons.
                 */
                paginate(tokens, wordsPerPage) {
                    const sentenceEnders = /[.!?…]/;
                    const pages = [];
                    let current = [];
                    let wordsInCurrent = 0;

                    for (const token of tokens) {
                        current.push(token);

                        if (token.type === 'word') {
                            wordsInCurrent++;
                        } else if (
                            wordsInCurrent >= wordsPerPage
                            && sentenceEnders.test(token.text ?? '')
                        ) {
                            pages.push(current);
                            current = [];
                            wordsInCurrent = 0;
                            continue;
                        }

                        if (wordsInCurrent >= wordsPerPage * 1.5) {
                            pages.push(current);
                            current = [];
                            wordsInCurrent = 0;
                        }
                    }

                    if (current.length) pages.push(current);

                    return pages.length ? pages : [[]];
                },

                nextPage() {
                    this.stopSpeaking();
                    const step = this.pageStep;
                    if (this.currentPage + step <= this.pages.length - 1) {
                        this.currentPage += step;
                    } else if (this.currentPage < this.pages.length - 1) {
                        // We can still move at least one page (e.g. odd tail in book mode).
                        this.currentPage = this.pages.length - 1;
                    }
                    this.persist();
                },

                prevPage() {
                    this.stopSpeaking();
                    const step = this.bookMode ? 2 : 1;
                    if (this.currentPage >= step) {
                        this.currentPage -= step;
                    } else if (this.currentPage > 0) {
                        this.currentPage = 0;
                    }
                    this.persist();
                },

                increaseFont() {
                    this.setFontIndex(this.fontIndex + 1);
                },

                decreaseFont() {
                    this.setFontIndex(this.fontIndex - 1);
                },

                setFontIndex(idx) {
                    const clamped = Math.max(0, Math.min(this.fontSizes.length - 1, idx));
                    if (clamped === this.fontIndex) return;

                    this.stopSpeaking();

                    // Remember reading position before re-pagination.
                    const offset = this.wordOffset;
                    this.fontIndex = clamped;
                    this.currentPage = this.findPageForOffset(offset);

                    this.persist();
                },

                setPageSize(words) {
                    if (words === this.wordsPerPage) return;

                    this.stopSpeaking();

                    const offset = this.wordOffset;
                    this.wordsPerPage = words;
                    this.currentPage = this.findPageForOffset(offset);

                    this.persist();
                },

                onBookModeChange() {
                    // Snap the current page to an even index so the spread starts on a left page.
                    if (this.bookMode && this.currentPage % 2 === 1) {
                        this.currentPage = Math.max(0, this.currentPage - 1);
                    }
                    this.persist();
                },

                // ---- TTS ----

                isHighlighted(page, idx, sIdx) {
                    const h = this.highlighted;
                    if (!h) return false;
                    if (h.page !== page || h.idx !== idx) return false;
                    // sIdx === null means the whole word is highlighted.
                    return h.sIdx === null || h.sIdx === sIdx;
                },

                setSpeechRate(rate) {
                    this.speechRate = rate;
                    this.persist();
                },

                speakSyllable(page, idx, sIdx) {
                    this.stopSpeaking();
                    const token = (this.pages[page] ?? [])[idx];
                    if (!token || token.type !== 'word') return;
                    const text = token.syllables[sIdx];
                    if (!text) return;
                    this.highlighted = { page, idx, sIdx };
                    this.speak(text, () => {
                        // Clear highlight only if still our utterance.
                        if (this.isHighlighted(page, idx, sIdx) && !this.isPlaying) {
                            this.highlighted = null;
                        }
                    });
                },

                toggleReadPage() {
                    if (this.isPlaying) {
                        this.stopSpeaking();
                    } else {
                        this.readVisiblePages();
                    }
                },

                readVisiblePages() {
                    const sequence = [];
                    sequence.push({ page: this.currentPage, tokens: this.pages[this.currentPage] ?? [] });
                    if (this.hasSecondPage) {
                        sequence.push({ page: this.currentPage + 1, tokens: this.pages[this.currentPage + 1] ?? [] });
                    }

                    this.isPlaying = true;
                    let s = 0;
                    let t = 0;

                    const next = () => {
                        if (!this.isPlaying) return;
                        if (s >= sequence.length) {
                            this.isPlaying = false;
                            this.highlighted = null;
                            return;
                        }
                        const { page, tokens: pageTokens } = sequence[s];
                        if (t >= pageTokens.length) {
                            s++;
                            t = 0;
                            next();
                            return;
                        }
                        const token = pageTokens[t];
                        if (token.type !== 'word') {
                            t++;
                            next();
                            return;
                        }
                        this.highlighted = { page, idx: t, sIdx: null };
                        this.speak(token.text, () => {
                            t++;
                            next();
                        });
                    };

                    next();
                },

                stopSpeaking() {
                    window.speechSynthesis.cancel();
                    this.isPlaying = false;
                    this.highlighted = null;
                },

                speak(text, onEnd) {
                    if (!('speechSynthesis' in window)) return;
                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = this.language;
                    utterance.rate = this.speechRate;
                    if (onEnd) utterance.onend = onEnd;
                    utterance.onerror = onEnd ?? null;
                    window.speechSynthesis.speak(utterance);
                },

                async toggleFullscreen() {
                    try {
                        if (!document.fullscreenElement) {
                            await this.$refs.article.requestFullscreen();
                        } else {
                            await document.exitFullscreen();
                        }
                    } catch (e) {
                        // Some browsers block non-user-initiated fullscreen — fall back to a focus class.
                        this.isFullscreen = !this.isFullscreen;
                    }
                },

                persist() {
                    try {
                        localStorage.setItem(storageKey, JSON.stringify({
                            fontIndex: this.fontIndex,
                            wordsPerPage: this.wordsPerPage,
                            currentPage: this.currentPage,
                            bookMode: this.bookMode,
                            speechRate: this.speechRate,
                        }));
                    } catch (e) {
                        // localStorage may be unavailable (private mode); ignore.
                    }
                },
            };
        }
    </script>
</div>
