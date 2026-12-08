<?php

use App\Models\Text;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('My texts')] class extends Component {
    /**
     * Delete one of the current user's texts.
     */
    public function delete(int $id): void
    {
        $text = auth()->user()->texts()->findOrFail($id);

        $this->authorize('delete', $text);

        $text->delete();

        Flux::toast(variant: 'success', text: __('Text deleted.'));

        unset($this->texts);
    }

    /**
     * The current user's texts, most recent first.
     *
     * @return Collection<int, Text>
     */
    #[Computed]
    public function texts(): Collection
    {
        return auth()->user()->texts()->latest()->get();
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 2xl:gap-8">
        <div class="flex items-center justify-between">
            <div>
                <flux:heading size="xl">{{ __('My texts') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Upload a text and read it broken into syllables.') }}</flux:text>
            </div>

            <flux:button :href="route('texts.create')" variant="primary" icon="plus" wire:navigate>
                {{ __('New text') }}
            </flux:button>
        </div>

        @if ($this->texts->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-12 text-center dark:border-zinc-700">
                <flux:heading>{{ __('No texts yet') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Add your first text to see it broken into syllables.') }}</flux:text>
                <flux:button :href="route('texts.create')" variant="primary" class="mt-4" wire:navigate>
                    {{ __('Add a text') }}
                </flux:button>
            </div>
        @else
            {{-- POLISH #3: enter/leave transitions when cards are added or removed.
                 POLISH #4: drag-and-drop card sorting (needs a `position` column
                 in the texts migration). Both snippets: alpinejs.dev/components. See POLISHING.md. --}}
            <ul class="grid gap-3">
                @foreach ($this->texts as $text)
                    <li class="flex items-center justify-between gap-4 rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900 2xl:p-6">
                        <div class="min-w-0 flex-1">
                            <flux:link :href="route('texts.show', $text)" wire:navigate class="block truncate text-base font-medium">
                                {{ $text->title }}
                            </flux:link>
                            <flux:text class="mt-1 text-sm">
                                {{ $text->language->label() }} · {{ $text->wordCountLabel() }}
                            </flux:text>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <flux:button :href="route('texts.show', $text)" size="sm" variant="ghost" icon="eye" wire:navigate>
                                {{ __('Read') }}
                            </flux:button>
                            <flux:button :href="route('texts.edit', $text)" size="sm" variant="ghost" icon="pencil-square" wire:navigate>
                                {{ __('Edit') }}
                            </flux:button>
                            <flux:button
                                size="sm"
                                variant="ghost"
                                icon="trash"
                                wire:click="delete({{ $text->id }})"
                                wire:confirm="{{ __('Delete this text?') }}"
                            >
                                {{ __('Delete') }}
                            </flux:button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
</div>
