# Text Syllables

[![tests](https://github.com/id5155ua/text-syllables/actions/workflows/tests.yml/badge.svg)](https://github.com/id5155ua/text-syllables/actions/workflows/tests.yml)
[![linter](https://github.com/id5155ua/text-syllables/actions/workflows/lint.yml/badge.svg)](https://github.com/id5155ua/text-syllables/actions/workflows/lint.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)
![PHP 8.3+](https://img.shields.io/badge/php-8.3%2B-777bb4.svg)

**English** · [Українська](README.uk.md)

A small web app that helps children learn to read. Paste a text or upload a `.txt` file, and the app splits every word into syllables. Then the child reads it page by page, with large fonts and optional read-aloud.

Supported text languages: **Ukrainian** (own rule-based algorithm) and **English** (TeX hyphenation patterns).

## Features

- Split text into syllables: `ма-ма`, `сон-це`, `хо-джу`, `read-ing`.
- Reader: pagination by word count, font sizes, book mode (two pages) on wide screens, fullscreen, keyboard navigation (`←` `→` pages, `↑` `↓` font).
- Read aloud with the browser Web Speech API (`uk-UA` / `en-US`), adjustable speed, tap a syllable to hear it.
- Manual editor: click between letters to add or remove a syllable break. Only the differences from the automatic split are stored; one click resets to automatic.
- Per-user texts with access policies; interface in English and Ukrainian.
- Authentication with Laravel Fortify: email verification, two-factor auth, optional registration.

## How syllabification works

Ukrainian (`app/Domain/Syllabifier/UkrainianSyllabifier.php`), school rules:

| Rule | Example |
|---|---|
| Number of syllables = number of vowels | `мама` → `ма-ма` |
| One consonant between vowels goes to the next syllable (V\|CV) | `мама` → `ма-ма` |
| Two or more consonants split after the first one (VC\|CV) | `сонце` → `сон-це` |
| `дж` / `дз` are never split | `ходжу` → `хо-джу` |
| `ь` and the apostrophe stay with the preceding consonant | `кільце` → `кіль-це` |

English (`EnglishSyllabifier.php`) uses [vanderlee/syllable](https://github.com/vanderlee/phpSyllable) with Liang's TeX patterns. It gives hyphenation points, which are close to, but not always the same as, spoken syllables.

The split runs once, when a text is created, and is stored as JSON (`texts.auto_syllabified`). Manual edits are stored separately (`texts.manual_overrides`).

## Tech stack

PHP 8.4 · Laravel 13 · Livewire 4 · Flux UI (free) · Alpine.js · Tailwind CSS 4 · Laravel Fortify · SQLite · PHPUnit 12 · Pint

## Requirements

- PHP 8.3+ with `pdo_sqlite`, `mbstring`, `intl`
- Composer 2
- Node.js 22+ and npm

## Getting started

```bash
git clone https://github.com/id5155ua/text-syllables.git
cd text-syllables
composer setup      # install deps, create .env, generate key, migrate, build assets
composer run dev    # server + queue + logs + Vite on http://localhost:8000
```

If `migrate` asks to create `database/database.sqlite`, answer yes.

Registration is enabled by default. To run a private instance, disable it and create users from the CLI:

```bash
# .env
FORTIFY_REGISTRATION=false
FORTIFY_RESET_PASSWORDS=false

php artisan user:create user@example.com "User Name"   # asks for a password, user is verified
```

## Testing

```bash
composer test       # config:clear + Pint check + PHPUnit
```

Tests use an in-memory SQLite database. CI runs on GitHub Actions (PHP 8.3, 8.4, 8.5).

## Project structure

```text
app/
  Domain/Syllabifier/     # Syllabifier contract, Manager, uk/en drivers, SyllabifiedText DTO
  Models/Text.php         # text + cached syllables + manual overrides
  Policies/TextPolicy.php # owner-only access
  Http/Middleware/SetLocale.php
resources/views/pages/
  texts/                  # Livewire single-file pages: index, create, show (reader), edit (syllable editor)
deploy/                   # example self-hosting setup (Docker + host nginx + Cloudflare)
tests/                    # Unit (syllabifiers, DTO) and Feature (pages, policy, auth, locale)
```

### Adding a language

1. Add a case to `App\Domain\Syllabifier\Language`.
2. Create a class that implements `Contracts\Syllabifier`.
3. Add `create{Code}Driver()` to `SyllabifierManager`.
4. Add the option to the create form and write tests.

## Self-hosting

`Dockerfile` builds a production image (nginx + php-fpm, port `8080`, SQLite in the `storage` volume). On start it runs migrations and caches config.

`deploy/` is an example setup for one server: the container listens on `127.0.0.1:8003`, host nginx terminates TLS and accepts only Cloudflare (proxied DNS record + Authenticated Origin Pulls). The app also joins an external Docker network `edge`; create it once with `docker network create edge`.

```bash
cp deploy/deploy.env.example deploy/deploy.env   # set DEPLOY_HOST (ssh host)
deploy/deploy.sh                                 # test → build → ship over ssh → release with rollback
```

See the comments in `deploy/syllables/*.sh` and `deploy/syllables/compose.yaml` for server preparation and backups.

## Roadmap

Planned UI polish is listed in [POLISHING.md](POLISHING.md).

## Contributing

Issues and pull requests are welcome. Please run `composer test` before you open a PR.

## License

[MIT](LICENSE) © Mykhailo Borovyk

## Acknowledgements

- [vanderlee/syllable](https://github.com/vanderlee/phpSyllable) — English hyphenation
- [Laravel Livewire starter kit](https://github.com/laravel/livewire-starter-kit) — project base
- [Flux UI](https://fluxui.dev) — UI components
