@props([
    'id',
    'property',
    'options' => [],
    'label' => null,
    'placeholder' => 'Pilih opsi',
    'error' => null,
    'describeId' => null,
])

@php
    $buttonId = $id.'-button';
    $listId = $id.'-list';
    $labelId = $id.'-label';
    $errorId = $describeId ?: $id.'-error';
    $hasError = filled($error);
    $labels = collect($options)->mapWithKeys(fn ($o) => [(string) $o['id'] => $o['label']])->all();
@endphp

<div>
    @if ($label)
        <label for="{{ $buttonId }}" id="{{ $labelId }}" class="block text-sm font-medium text-zinc-700 mb-1.5">{{ $label }}</label>
    @endif

    <div wire:key="select-field-{{ $id }}"
        x-data="{
            open: false,
            selectedId: $wire.entangle(@js($property)),
            labels: @js($labels),
            placeholder: @js($placeholder),
            get selectedLabel() {
                return this.labels[String(this.selectedId ?? '')] ?? this.placeholder;
            },
            select(id) {
                this.selectedId = id;
                this.open = false;
            }
        }"
        class="relative"
        @keydown.escape="if (open) { $event.preventDefault(); open = false; }">
        <button type="button" id="{{ $buttonId }}"
            @click="open = !open" @click.outside="open = false"
            :aria-expanded="open.toString()"
            aria-haspopup="listbox"
            aria-controls="{{ $listId }}"
            @if ($label) aria-labelledby="{{ $labelId }}" @endif
            aria-invalid="{{ $hasError ? 'true' : 'false' }}"
            @if ($hasError) aria-describedby="{{ $errorId }}" @endif
            class="w-full flex items-center justify-between gap-2 rounded-xl border-2 border-zinc-200 bg-white px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20"
            :class="selectedId ? 'text-zinc-900' : 'text-zinc-500'">
            <span x-text="selectedLabel" class="truncate"></span>
            <svg class="size-4 text-zinc-400 shrink-0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div x-show="open" x-transition x-cloak
            class="absolute z-20 w-full mt-1 bg-white border border-zinc-200 rounded-xl shadow-lg max-h-56 overflow-y-auto">
            <ul id="{{ $listId }}" class="py-1" role="listbox"
                @if ($label) aria-labelledby="{{ $labelId }}" @endif>
                @forelse ($options as $option)
                    <li wire:key="{{ $id }}-opt-{{ $option['id'] }}">
                        <button type="button" role="option"
                            :aria-selected="(String(selectedId) === @js((string) $option['id'])).toString()"
                            @click="select(@js((string) $option['id']))"
                            class="w-full text-left px-4 py-2 text-sm hover:bg-brand-50 hover:text-brand-700 transition-colors focus:outline-none focus:bg-brand-50 focus:text-brand-700"
                            :class="String(selectedId) === @js((string) $option['id']) ? 'bg-brand-50 text-brand-700 font-medium' : 'text-zinc-700'">
                            {{ $option['label'] }}
                        </button>
                    </li>
                @empty
                    <li class="px-4 py-2 text-sm text-zinc-500">
                        Tidak ada pilihan tersedia.
                    </li>
                @endforelse
            </ul>
        </div>
    </div>

    @if ($hasError)
        <p id="{{ $errorId }}" class="mt-1 text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
