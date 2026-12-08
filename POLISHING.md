# Polishing TODO — Alpine.js component integration points

Small UX improvements that can use components from
<https://alpinejs.dev/components>. Take one snippet at a time; do not add
them all at once.

Each item is an integration point in the code. The matching files contain
inline `POLISH:` markers (`{{-- POLISH: ... --}}` in Blade).

| # | Where | What to add | File |
|---|-------|-------------|------|
| 1 | Syllable editor: separators between letters | **Tooltip** on hover: "Click to add/remove a break". Helpful for young readers. | `resources/views/pages/texts/⚡edit.blade.php` |
| 2 | Sidebar (global) | **Command Palette** on `⌘K` / `Ctrl+K`: jump to any text by title, plus a "New text" action. | `resources/views/layouts/app/sidebar.blade.php` |
| 3 | Text list (index) | **Enter/leave transitions** when cards are added or removed (fade + slide). | `resources/views/pages/texts/⚡index.blade.php` |
| 4 | Text list (index) | **Drag-and-drop sorting** of cards in the user's own reading order (needs a `position` column in the `texts` migration). | `resources/views/pages/texts/⚡index.blade.php` + migration |
| 5 | Reading page (show) | **Focus mode toggle**: hide everything except the text (collapse sidebar, larger font). | `resources/views/pages/texts/⚡show.blade.php` |
| 6 | Create form | **File dropzone** with drag-and-drop instead of the plain `<input type="file">`. | `resources/views/pages/texts/⚡create.blade.php` |

## Already covered by Flux UI (do not duplicate)

- forms (`flux:input`, `flux:textarea`, `flux:radio`, `flux:switch`, `flux:checkbox`)
- buttons and icons (`flux:button`, Lucide icons)
- toast notifications (`Flux::toast()`)
- confirmation prompts (`wire:confirm`)
- sidebar and mobile menu
- profile dropdown

Replace these with Alpine components only if Flux stops fitting the style or needs.

## Integration principle

Alpine Components use a copy-paste model: take one component, copy the markup
into the Blade file, adapt it to Tailwind v4 and dark mode. No npm packages and
no CDN links — only markup and Alpine expressions (Alpine is already loaded by
Livewire/Flux).
