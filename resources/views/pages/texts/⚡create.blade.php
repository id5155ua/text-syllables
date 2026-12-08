<?php

use App\Domain\Syllabifier\Language;
use App\Domain\Syllabifier\SyllabifierManager;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new #[Title('New text')] class extends Component {
    use WithFileUploads;

    #[Validate('required|string|max:255')]
    public string $title = '';

    public string $language = 'uk';

    #[Validate('nullable|string|max:30000')]
    public string $source = '';

    /**
     * Optional .txt upload (max 200 KB, UTF-8 expected).
     */
    #[Validate('nullable|file|mimes:txt|max:200')]
    public ?TemporaryUploadedFile $file = null;

    /**
     * Persist the text and syllabify it through the language-specific driver.
     */
    public function save(SyllabifierManager $manager): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'language' => ['required', Rule::in(array_column(Language::cases(), 'value'))],
            'source' => 'required_without:file|nullable|string|max:30000',
            'file' => 'required_without:source|nullable|file|mimes:txt|max:200',
        ]);

        $language = Language::from($this->language);
        $content = trim($this->resolveContent());

        if ($content === '') {
            $this->addError('source', __('The text content cannot be empty.'));

            return;
        }

        $syllabified = $manager->for($language)->syllabify($content);

        $text = auth()->user()->texts()->create([
            'title' => $this->title,
            'language' => $language,
            'source' => $content,
            'auto_syllabified' => $syllabified->toArray(),
            'manual_overrides' => null,
        ]);

        Flux::toast(variant: 'success', text: __('Text added.'));

        $this->redirectRoute('texts.show', $text, navigate: true);
    }

    /**
     * Return either the uploaded file's contents or the pasted source string.
     */
    private function resolveContent(): string
    {
        if ($this->file !== null) {
            $raw = file_get_contents($this->file->getRealPath());

            return $raw === false ? '' : $raw;
        }

        return $this->source;
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6 2xl:max-w-4xl 2xl:gap-8">
        <div>
            <flux:heading size="xl">{{ __('Add a new text') }}</flux:heading>
            <flux:text class="mt-1">{{ __('Paste a passage or upload a .txt file. We will break it into syllables.') }}</flux:text>
        </div>

        <form wire:submit="save" class="flex flex-col gap-6">
            <flux:input
                wire:model="title"
                :label="__('Title')"
                required
                autofocus
                :placeholder="__('e.g. Reading practice 1')"
            />

            <flux:radio.group wire:model="language" :label="__('Language')">
                <flux:radio value="uk" :label="__('Українська')" />
                <flux:radio value="en" :label="__('English')" />
            </flux:radio.group>

            <flux:textarea
                wire:model="source"
                :label="__('Paste text')"
                :placeholder="__('Paste the passage here…')"
                rows="10"
            />

            {{-- POLISH #6: replace the plain file input with a drag-and-drop dropzone
                 (alpinejs.dev/components → File Upload). See POLISHING.md. --}}
            <div>
                <flux:input
                    type="file"
                    wire:model="file"
                    :label="__('…or upload a .txt file')"
                    accept=".txt,text/plain"
                />
                <flux:text class="mt-1 text-sm">{{ __('UTF-8 encoded, up to 200 KB.') }}</flux:text>
            </div>

            <div class="flex items-center justify-end gap-3">
                <flux:button :href="route('texts.index')" variant="ghost" wire:navigate>
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button type="submit" variant="primary">
                    {{ __('Add text') }}
                </flux:button>
            </div>
    </form>
</div>
