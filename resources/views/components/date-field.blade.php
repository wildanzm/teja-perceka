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
    'seed' => null,
    'inputClass' => 'flex min-h-11 w-full min-w-0 cursor-pointer items-center justify-center rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-center text-sm leading-5 text-zinc-900 shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700',
])

@php
    $isMonth = $mode === 'month';
    $isYear = $mode === 'year';
    $isWeek = $mode === 'week';
    $valueFormat = $isMonth ? 'Y-m' : 'Y-m-d';
    $inputId = $id.'-input';
    $errorId = $describeId ?: $id.'-error';
    $hasError = filled($error);
    $placeholder = match (true) {
        $isWeek => 'Pilih minggu',
        $isMonth => 'Pilih bulan',
        default => 'Pilih tanggal',
    };
    $weekStart = $isWeek && filled($seed) ? \App\Support\SafeDates::week((string) $seed) : null;
    $displayValue = match (true) {
        ! filled($seed) => $placeholder,
        $isMonth => \App\Support\SafeDates::month((string) $seed)->translatedFormat('F Y'),
        $isWeek => $weekStart->translatedFormat('d M Y').' – '.$weekStart->copy()->addDays(6)->translatedFormat('d M Y'),
        default => \App\Support\SafeDates::day((string) $seed)->translatedFormat('d F Y'),
    };
@endphp

<div data-date-field
    data-invalid="{{ $hasError ? 'true' : 'false' }}"
    @if ($hasError) data-described-by="{{ $errorId }}" @endif>
    @if ($label)
        <label for="{{ $id.'-button' }}" class="{{ $labelClass }}">{{ $label }}</label>
    @endif

    @if ($isYear)
        {{-- Year picker: click the trigger, then use arrows to change year. --}}
        <div data-year-picker wire:key="date-field-{{ $id }}"
            x-data="{
                open: false,
                dropUp: false,
                value: @js((string) $seed),
                serverValue: $wire.entangle(@js($property)),
                maxYear: {{ $maxToday ? '(new Date()).getFullYear()' : 'null' }},
                toggle() {
                    this.open = ! this.open;
                    if (! this.open) return;
                    // Flip above the trigger when the panel would run past the viewport.
                    this.dropUp = this.$el.getBoundingClientRect().bottom > window.innerHeight - 160;
                },
                step(delta) {
                    const current = Number(this.value) || this.maxYear || new Date().getFullYear();
                    const next = current + delta;
                    if (next < 1900 || (this.maxYear !== null && next > this.maxYear)) return;

                    this.value = String(next);
                    this.$wire.set(@js($property), this.value, @js($live));
                },
                init() {
                    this.$watch('serverValue', (next) => {
                        const year = String(next ?? '');
                        if (year && year !== this.value) this.value = year;
                    });
                },
            }"
            class="relative min-w-0"
            @click.outside="open = false"
            @keydown.escape="open = false">
            <button type="button" id="{{ $id }}-button"
                @click="toggle()"
                :aria-expanded="open.toString()"
                aria-haspopup="dialog"
                aria-controls="{{ $id }}-panel"
                aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                @if ($hasError) aria-describedby="{{ $errorId }}" @endif
                {{ $attributes->only(['aria-label', 'aria-labelledby']) }}
                class="flex min-h-11 w-full min-w-0 cursor-pointer items-center justify-center rounded-xl border border-zinc-300 bg-white px-3.5 text-sm leading-5 text-zinc-900 shadow-sm transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus-visible:outline-red-700">
                <span class="w-full cursor-default text-center font-normal tabular-nums [overflow-wrap:break-word]" x-text="value || 'Pilih tahun'">{{ $seed }}</span>
            </button>

            <div x-show="open" x-transition x-cloak
                id="{{ $id }}-panel"
                role="dialog"
                :class="dropUp ? 'bottom-full mb-1' : 'top-full mt-1'"
                class="absolute left-0 z-30 w-full min-w-[10.5rem] rounded-xl border border-zinc-300 bg-white p-2 shadow-xl">
                <div class="flex items-center gap-1">
                    <button type="button" @click="step(-1)" :disabled="Number(value) <= 1900"
                        aria-label="Tahun sebelumnya"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-zinc-700 transition-colors hover:bg-zinc-100 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg class="size-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>
                    <span class="min-w-0 flex-1 rounded-lg px-1 py-1 text-center text-sm font-normal tabular-nums text-zinc-900" x-text="value">{{ $seed }}</span>
                    <button type="button" @click="step(1)" :disabled="maxYear !== null && Number(value) >= maxYear"
                        aria-label="Tahun berikutnya"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-zinc-700 transition-colors hover:bg-zinc-100 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg class="size-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    @else
        {{-- Flatpickr owns the input element it mounts on, so the wrapper can be
             re-rendered by Livewire while the picker DOM stays put. --}}
        <div wire:key="date-field-{{ $id }}" wire:ignore
        x-data="{
            value: @js((string) $seed),
            serverValue: $wire.entangle(@js($property)),
            fp: null,
            _onReady: null,
            mount() {
                if (this.fp || !this.$refs.dateInput || !window.lfvMountDatePicker) return;
                // A morph can leave a picker attached to a replaced input, so drop
                // any stale instance before mounting a fresh one.
                this.$refs.dateInput._flatpickr?.destroy();
                this.fp = window.lfvMountDatePicker(
                    this.$refs.dateInput,
                    this.$el.closest('[data-date-field]'),
                    this.value,
                    { mode: @js($mode), maxToday: {{ $maxToday ? 'true' : 'false' }} },
                    (val) => { this.value = val; }
                );
            },
            // Reflect a value that came from the server into the picker without
            // echoing it back as a user edit.
            applyServerValue(next) {
                const value = String(next ?? '');
                if (!this.fp || !value) return;
                const format = @js($valueFormat);
                const current = this.fp.selectedDates?.[0]
                    ? window.flatpickr.formatDate(this.fp.selectedDates[0], format)
                    : '';
                if (value === current) return;
                this.fp.setDate(value, false, format);
                this.value = value;
            },
            init() {
                // The picker helper comes from the deferred app bundle, and Alpine can
                // boot before it lands. Try immediately, then wait for the ready event;
                // as a last resort poll briefly so a missed event cannot leave the
                // input inert.
                if (window.lfvMountDatePicker) {
                    this.mount();
                } else {
                    this._onReady = () => this.mount();
                    window.addEventListener('lfv:ready', this._onReady, { once: true });

                    let attempts = 50;
                    const poll = () => {
                        if (this.fp || attempts-- <= 0) return;
                        if (window.lfvMountDatePicker) {
                            this.mount();
                            return;
                        }
                        setTimeout(poll, 100);
                    };
                    setTimeout(poll, 100);
                }

                this.$watch('value', () => {
                    this.$wire.set(@js($property), this.value, @js($live));
                });

                this.$watch('serverValue', (next) => this.applyServerValue(next));
            },
            destroy() {
                if (this._onReady) {
                    window.removeEventListener('lfv:ready', this._onReady);
                    this._onReady = null;
                }
                this.fp?.destroy();
                this.fp = null;
            }
        }" class="relative min-w-0">
        <input type="text" id="{{ $inputId }}" x-ref="dateInput" placeholder="{{ $placeholder }}"
            autocomplete="off" value="{{ $seed }}" readonly tabindex="-1" aria-hidden="true"
            class="sr-only" />
        <button type="button" id="{{ $id }}-button" aria-haspopup="dialog"
            aria-expanded="false"
            @if (! $label && ! $attributes->has('aria-labelledby')) aria-label="{{ $attributes->get('aria-label', $placeholder) }}" @endif
            aria-invalid="{{ $hasError ? 'true' : 'false' }}"
            @if ($hasError) aria-describedby="{{ $errorId }}" @endif
            {{ $attributes->only(['aria-labelledby']) }}
            @click="fp?.open()"
            class="{{ $inputClass }} border-zinc-300 text-zinc-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus-visible:outline-red-700">
            <span data-date-value class="w-full whitespace-normal text-center leading-5 [overflow-wrap:break-word]">{{ $displayValue }}</span>
        </button>
    </div>
    @endif

    @if ($hasError)
        <p id="{{ $errorId }}" class="mt-1 text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
