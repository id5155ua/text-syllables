@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-center">
    <p class="mb-1 text-xs text-zinc-500 dark:text-zinc-400">
        {{ __('Powered by Laravel') }}
    </p>
    <flux:heading size="xl">{{ $title }}</flux:heading>
    <flux:subheading>{{ $description }}</flux:subheading>
</div>
