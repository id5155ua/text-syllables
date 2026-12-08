<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => __('Read texts broken into syllables')])
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        {{-- Language switcher (EN | UA), top-right corner --}}
        <div class="absolute top-4 right-4 flex items-center gap-3 text-sm sm:top-6 sm:right-6">
            <form method="POST" action="{{ route('locale.switch', 'en') }}" class="inline">
                @csrf
                <button
                    type="submit"
                    class="cursor-pointer transition-colors {{
                        app()->getLocale() === 'en'
                            ? 'font-bold text-zinc-900 dark:text-zinc-100'
                            : 'text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'
                    }}"
                >
                    EN
                </button>
            </form>
            <span class="text-zinc-300 dark:text-zinc-700">|</span>
            <form method="POST" action="{{ route('locale.switch', 'uk') }}" class="inline">
                @csrf
                <button
                    type="submit"
                    class="cursor-pointer transition-colors {{
                        app()->getLocale() === 'uk'
                            ? 'font-bold text-zinc-900 dark:text-zinc-100'
                            : 'text-zinc-500 hover:text-zinc-700 dark:text-zinc-400 dark:hover:text-zinc-200'
                    }}"
                >
                    UA
                </button>
            </form>
        </div>

        <main class="flex min-h-screen flex-col items-center justify-center px-6 py-12">
            <div class="mx-auto max-w-3xl text-center">
                <h1 class="text-balance text-4xl font-bold leading-tight tracking-tight sm:text-5xl md:text-6xl lg:text-7xl">
                    {{ __('Read texts broken into syllables') }}
                </h1>
                <p class="mt-6 text-balance text-lg leading-relaxed text-zinc-600 dark:text-zinc-400 sm:text-xl md:text-2xl">
                    {{ __('Upload a text in English or Ukrainian. We split it into syllables for easier reading.') }}
                </p>

                {{-- Emoji: shows DEFAULT on load and when mouse leaves;
                     picks a random one from RANDOM_EMOJIS on hover. --}}
                <div
                    id="welcome-emoji"
                    class="mt-10 inline-block cursor-pointer text-7xl leading-none transition-transform select-none hover:scale-110 sm:text-8xl"
                    onmouseenter="welcomeEmojiRandom()"
                    onmouseleave="welcomeEmojiReset()"
                    role="img"
                    aria-label="reading emoji"
                >📖</div>

                <div class="mt-12 flex flex-col items-center justify-center gap-4 sm:flex-row sm:gap-6">
                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex min-h-[3rem] items-center justify-center rounded-md bg-zinc-900 px-8 text-base font-medium text-white transition-colors hover:bg-zinc-800 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
                        >
                            {{ __('Get started') }}
                        </a>
                    @endif
                    @if (Route::has('login'))
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex min-h-[3rem] items-center justify-center text-base text-zinc-600 underline-offset-4 hover:underline dark:text-zinc-400"
                        >
                            {{ __('Already have an account? Log in') }}
                        </a>
                    @endif
                </div>
            </div>
        </main>

        <script>
            /* ============================================================
             *   Welcome page emoji — customize freely
             * ============================================================
             *
             *   DEFAULT_EMOJI:
             *     Shown on initial page load AND whenever the mouse
             *     leaves the emoji area.
             *
             *   RANDOM_EMOJIS:
             *     Pool of emojis shown one at a time while the cursor
             *     hovers over the emoji. Each hover picks a random one
             *     from this list. Add or remove entries to taste.
             *
             * ============================================================ */
            const DEFAULT_EMOJI = '📖';

            const RANDOM_EMOJIS = [
                '📚', '🎓', '✏️', '📝', '🧠',
                '✨', '🌟', '💫', '🚀', '🎯',
                '🌈', '🎨', '🦉', '🐱', '🐶',
                '🌳', '☀️', '🍎', '😀', '😊',
            ];
            /* ============================================================ */

            const welcomeEmojiEl = document.getElementById('welcome-emoji');
            welcomeEmojiEl.textContent = DEFAULT_EMOJI;

            // Remember the last random pick so we never show it twice in a row.
            let welcomeEmojiPrev = null;

            function welcomeEmojiRandom() {
                let next;
                if (RANDOM_EMOJIS.length <= 1) {
                    next = RANDOM_EMOJIS[0];
                } else {
                    // Re-roll until we get something different from last time.
                    do {
                        next = RANDOM_EMOJIS[Math.floor(Math.random() * RANDOM_EMOJIS.length)];
                    } while (next === welcomeEmojiPrev);
                }
                welcomeEmojiPrev = next;
                welcomeEmojiEl.textContent = next;
            }

            function welcomeEmojiReset() {
                welcomeEmojiEl.textContent = DEFAULT_EMOJI;
            }
        </script>
    </body>
</html>
