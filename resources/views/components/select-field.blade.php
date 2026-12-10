@props([
    'id',
    'property',
    'options' => [],
    'label' => null,
    'labelClass' => 'block text-sm font-medium text-zinc-700 mb-1.5',
    'placeholder' => 'Pilih opsi',
    'error' => null,
    'describeId' => null,
    'live' => false,
    'seed' => null,
    'nullable' => false,
    'valueClass' => 'truncate',
])

@php
    $buttonId = $id.'-button';
    $listId = $id.'-list';
    $labelId = $id.'-label';
    $errorId = $describeId ?: $id.'-error';
    $hasError = filled($error);
    $normalized = collect($options)->map(function ($option, $key) {
        return is_array($option) ? $option : ['id' => (string) $key, 'label' => $option];
    })->values()->all();
    $labels = collect($normalized)->mapWithKeys(fn ($o) => [(string) $o['id'] => $o['label']])->all();
@endphp

<div>
    @if ($label)
        <label for="{{ $buttonId }}" id="{{ $labelId }}" class="{{ $labelClass }}">{{ $label }}</label>
    @endif

    <div wire:key="select-field-{{ $id }}"
        x-data="{
            open: false,
            selectedId: $wire.entangle(@js($property)){{ $live ? '.live' : '' }},
            labels: @js($labels),
            placeholder: @js($placeholder),
            dropUp: false,
            toggle() {
                this.open = !this.open;
                if (this.open) this.dropUp = this.$el.getBoundingClientRect().bottom > window.innerHeight - 240;
            },
            get selectedLabel() {
                return this.labels[String(this.selectedId ?? '')] ?? this.placeholder;
            },
        }"
        class="relative min-w-0"
        @keydown.escape="if (open) { $event.preventDefault(); open = false; }">
        <button type="button" id="{{ $buttonId }}"
            @click="toggle()" @click.outside="open = false"
            :aria-expanded="open.toString()"
            aria-haspopup="listbox"
            aria-controls="{{ $listId }}"
            @if ($label) aria-labelledby="{{ $labelId }}" @endif
            {{ $attributes->only(['aria-label', 'aria-labelledby']) }}
            aria-invalid="{{ $hasError ? 'true' : 'false' }}"
            @if ($hasError) aria-describedby="{{ $errorId }}" @endif
            class="flex min-h-11 w-full min-w-0 cursor-pointer items-center justify-between gap-2 rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-left text-sm leading-5 text-zinc-900 shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus-visible:outline-red-700"
            :class="selectedId ? 'text-zinc-900' : 'text-zinc-500'">
            <span class="min-w-0 flex-1 {{ $valueClass }} text-left" x-text="selectedLabel" x-bind:title="selectedLabel">{{ $labels[(string) $seed] ?? $placeholder }}</span>
            <svg class="size-4 shrink-0 text-zinc-400" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div x-show="open" x-transition x-cloak
            :class="dropUp ? 'bottom-full mb-1' : 'top-full mt-1'"
            class="absolute left-0 z-30 max-h-56 min-w-full w-max max-w-[calc(100vw-2rem)] overflow-y-auto rounded-xl border border-zinc-300 bg-white shadow-xl">
            <ul id="{{ $listId }}" class="py-1" role="listbox" @if ($label) aria-labelledby="{{ $labelId }}" @endif>
                @forelse ($normalized as $option)
                    <li wire:key="{{ $id }}-opt-{{ $option['id'] }}">
                        <button type="button" role="option"
                            :aria-selected="(String(selectedId) === @js((string) $option['id'])).toString()"
                            @click="selectedId = @js((string) $option['id']); open = false"
                            class="min-h-11 w-full whitespace-normal px-4 py-2 text-left text-sm leading-5 [overflow-wrap:break-word] transition-colors hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-brand-700"
                            :class="String(selectedId) === @js((string) $option['id']) ? 'bg-brand-50 text-brand-700 font-medium' : 'text-zinc-700'">
                            {{ $option['label'] }}
                        </button>
                    </li>
                @empty
                    <li class="px-4 py-2 text-sm text-zinc-500">Tidak ada pilihan tersedia.</li>
                @endforelse
            </ul>
        </div>
    </div>
    @if ($hasError)
        <p id="{{ $errorId }}" class="mt-1 text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
