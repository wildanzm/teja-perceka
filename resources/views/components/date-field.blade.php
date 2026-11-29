@props([
    'id',
    'property',
    'mode' => 'day',
    'label' => null,
    'labelClass' => 'block text-sm font-medium text-zinc-700 mb-1.5',
    'maxToday' => true,
    'live' => false,
    'error' => null,
    'describeId' => null,
    'inputClass' => 'w-full rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm leading-5 h-11 leading-5 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors cursor-pointer',
])

@php
    $isMonth = $mode === 'month';
    $valueFormat = $isMonth ? 'Y-m' : 'Y-m-d';
    $inputId = $id.'-input';
    $errorId = $describeId ?: $id.'-error';
    $hasError = filled($error);
    $placeholder = $isMonth ? 'Pilih bulan' : 'Pilih tanggal';
@endphp

<div data-date-field
    data-invalid="{{ $hasError ? 'true' : 'false' }}"
    @if ($hasError) data-described-by="{{ $errorId }}" @endif>
    @if ($label)
        <label for="{{ $inputId }}" class="{{ $labelClass }}">{{ $label }}</label>
    @endif

    <div wire:ignore wire:key="date-field-{{ $id }}"
        x-data="{
            value: $wire.entangle(@js($property)){{ $live ? '.live' : '' }},
            fp: null,
            _onReady: null,
            mount() {
                if (this.fp || !this.$refs.dateInput || !window.lfvMountDatePicker) return;
                this.fp = window.lfvMountDatePicker(
                    this.$refs.dateInput,
                    this.$el.closest('[data-date-field]'),
                    this.value,
                    { mode: @js($mode), maxToday: {{ $maxToday ? 'true' : 'false' }} },
                    (val) => { this.value = val; }
                );
            },
            init() {
                if (window.lfvMountDatePicker) {
                    this.mount();
                } else {
                    this._onReady = () => this.mount();
                    window.addEventListener('lfv:ready', this._onReady, { once: true });
                }
                this.$watch('value', (next) => {
                    if (!this.fp) return;
                    if (!next) { this.fp.clear(false); return; }
                    if (next !== this.fp.input.value) {
                        this.fp.setDate(next, false, @js($valueFormat));
                    }
                });
            },
            destroy() {
                if (this._onReady) {
                    window.removeEventListener('lfv:ready', this._onReady);
                    this._onReady = null;
                }
                this.fp?.destroy();
                this.fp = null;
            }
        }">
        <input type="text" id="{{ $inputId }}" x-ref="dateInput" placeholder="{{ $placeholder }}"
            autocomplete="off"
            class="{{ $inputClass }} aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20" />
    </div>

    @if ($hasError)
        <p id="{{ $errorId }}" class="mt-1 text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
