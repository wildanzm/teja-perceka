<div class="flex flex-col gap-6 max-w-full mx-auto w-full pb-20" x-data x-init="
    $wire.on('swal-alert', (event) => {
        const e = Array.isArray(event) ? event[0] : event;
        window.Swal.fire({
            icon: e.icon ?? 'info',
            title: e.title ?? '',
            text: e.text ?? '',
            timer: e.icon === 'success' ? 2500 : undefined,
            timerProgressBar: e.icon === 'success',
            showConfirmButton: e.icon !== 'success',
            confirmButtonText: 'OK',
            confirmButtonColor: '#f59e0b',
            customClass: {
                popup: 'rounded-2xl shadow-2xl font-sans',
                title: 'text-zinc-900 font-semibold',
                htmlContainer: 'text-zinc-600',
                timerProgressBar: 'bg-amber-400',
            },
        });
    });
    $wire.on('swal-redirect', (event) => {
        const url = Array.isArray(event) ? event[0]?.url : event?.url;
        if (url) {
            setTimeout(() => { window.location.href = url; }, 2600);
        }
    });
">
    @if (session()->has('status'))
        <div class="p-4 mb-2 text-sm text-brand-900 bg-brand-100 rounded-xl border border-brand-200 flex items-center gap-3 shadow-sm"
            role="alert">
            <svg class="size-5 text-brand-600 shrink-0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium">{{ session('status') }}</span>
        </div>
    @endif


    {{-- Edit mode banner --}}
    @if ($isEditing)
        <div class="flex items-center gap-3 p-4 bg-amber-50 border border-amber-200 rounded-2xl shadow-sm">
            <div class="size-9 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                <svg class="size-5 text-amber-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-amber-900">Mode Edit</p>
                <p class="text-xs text-amber-700 mt-0.5">Anda sedang mengubah data transaksi yang sudah ada. Simpan
                    untuk memperbarui.</p>
            </div>
            <flux:button variant="ghost" size="sm" :href="route('history-recap')" wire:navigate icon="x-mark"
                aria-label="Batal edit" title="Batal edit"
                class="shrink-0 text-amber-700 hover:bg-amber-100" />
        </div>
    @endif

    <form wire:submit="submit" class="flex flex-col gap-5 sm:gap-6">

        {{-- Header / date --}}
        <div class="bg-white rounded-2xl p-5 sm:p-6 shadow-sm border border-brand-100">
            <h2 class="text-lg font-semibold text-brand-900 mb-4 flex items-center gap-2">
                <svg class="size-5 text-brand-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
                Periode Transaksi
            </h2>

            <x-date-field
                id="transaction_date"
                property="transactionDate"
                label="Tanggal Input"
                max-today
                live
                input-class="text-base w-full rounded-xl border-2 border-brand-500 px-3.5 py-2.5 text-zinc-900 focus:outline-none focus:border-brand-600 focus:ring-4 focus:ring-brand-500/20 transition-colors shadow-sm cursor-pointer"
                :error="$errors->first('transactionDate')"
                describe-id="transaction-date-error" />
        </div>

        @if ($alreadySubmitted && !$isEditing)
            <div
                class="bg-white rounded-2xl p-8 sm:p-10 shadow-sm border border-brand-100 text-center flex flex-col items-center justify-center">
                <div class="size-16 rounded-full bg-brand-100 flex items-center justify-center mb-4">
                    <svg class="size-8 text-brand-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h2 class="text-xl font-bold text-brand-900 mb-2">Transaksi Sudah Diisi</h2>
                <p class="text-zinc-500 mb-6 max-w-md">
                    Anda sudah mengisi transaksi untuk {{ $isWeekly ? 'minggu' : 'tanggal' }} ini
                    ({{ \App\Support\SafeDates::day($transactionDate)->translatedFormat('d F Y') }}).
                    Silakan cek halaman Rekap Pendapatan untuk melihat atau mengubah detailnya.
                </p>
                <flux:button variant="primary" :href="route('unit.transaction-history')" wire:navigate
                    icon="document-chart-bar">
                    Lihat Rekap Pendapatan
                </flux:button>
            </div>
        @else
            {{-- Category list --}}
            <div class="bg-white rounded-2xl shadow-sm border border-brand-100 overflow-hidden">
                <div class="p-5 border-b border-brand-100 bg-brand-50/50">
                    <h2 class="text-lg font-semibold text-brand-900 flex items-center gap-2">
                        <svg class="size-5 text-brand-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            <text x="12" y="15.5" text-anchor="middle" font-weight="700" font-size="10"
                                fill="currentColor" stroke="none" font-family="sans-serif">Rp</text>
                        </svg>
                        Rincian Pemasukan
                    </h2>
                </div>

                <div class="flex flex-col divide-y divide-brand-100">
                    @foreach ($inputs as $id => $input)
                        @php($category = $this->categoryList->get($id))
                        @continue(! $category)
                        <div class="p-5 flex flex-col gap-3">
                            <div class="flex justify-between items-start mb-2">
                                @if ($input['type'] === 'flat')
                                    <span id="category-label-{{ $id }}" class="text-base font-semibold text-zinc-900">{{ $category->name }}</span>
                                @else
                                    <label for="category-input-{{ $id }}" class="text-base font-semibold text-zinc-900">{{ $category->name }}</label>
                                @endif
                                @if (in_array($input['type'], ['harga_x_qty', 'tahunan', 'flat']))
                                    <span
                                        class="text-xs font-semibold px-2.5 py-1 bg-brand-100 text-brand-800 rounded-md border border-brand-200">
                                        Rp
                                        {{ number_format($category->priceAt(\App\Support\SafeDates::day($transactionDate)), 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>

                            @if ($input['type'] === 'harga_x_qty' || $input['type'] === 'tahunan')
                                <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
                                    <div class="w-full sm:w-1/2">
                                        <input type="number" id="category-input-{{ $id }}" inputmode="numeric" placeholder="Jumlah"
                                            wire:model.live.debounce.300ms="inputs.{{ $id }}.quantity"
                                            aria-invalid="{{ $errors->has("inputs.{$id}.quantity") ? 'true' : 'false' }}"
                                            @error("inputs.{$id}.quantity") aria-describedby="category-error-{{ $id }}" @enderror
                                            class="text-base w-full rounded-xl border-2 border-brand-500 px-3.5 py-2.5 text-zinc-900 focus:outline-none focus:border-brand-600 focus:ring-4 focus:ring-brand-500/20 transition-colors shadow-sm aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20"
                                            min="0" />
                                        @error("inputs.{$id}.quantity")
                                            <p id="category-error-{{ $id }}" class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div class="w-full sm:w-1/2 sm:text-right">
                                        <div class="text-xs text-zinc-500 mb-1 font-medium uppercase tracking-wider">
                                            Subtotal</div>
                                        <div class="text-lg font-semibold text-brand-700">
                                            Rp {{ number_format($input['subtotal'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                </div>
                            @elseif ($input['type'] === 'flat')
                                <div
                                    class="flex flex-col sm:flex-row gap-4 sm:items-center sm:justify-between bg-zinc-50 p-3 rounded-xl border border-zinc-100">
                                    <label for="category-input-{{ $id }}" class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" id="category-input-{{ $id }}" wire:model.live.debounce.250ms="inputs.{{ $id }}.active"
                                            aria-describedby="category-label-{{ $id }}"
                                            class="size-4 rounded border-2 border-brand-500 text-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-500/20">
                                        <span class="text-sm font-medium text-zinc-700">Ada Pemasukan</span>
                                    </label>
                                    <div class="sm:text-right">
                                        <div class="text-lg font-semibold text-brand-700">
                                            Rp {{ number_format($input['subtotal'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                </div>
                            @elseif ($input['type'] === 'bebas')
                                <div class="flex flex-col gap-1.5">
                                    <div class="w-full relative">
                                        <span
                                            class="absolute inset-y-0 left-0 flex items-center pl-4 text-zinc-500 font-medium pointer-events-none">Rp</span>
                                        <input type="text" id="category-input-{{ $id }}" inputmode="numeric" data-rupiah placeholder="0"
                                            wire:model.live.debounce.300ms="inputs.{{ $id }}.amount"
                                            aria-invalid="{{ $errors->has("inputs.{$id}.amount") ? 'true' : 'false' }}"
                                            @error("inputs.{$id}.amount") aria-describedby="category-error-{{ $id }}" @enderror
                                            class="text-base pl-10 w-full font-medium rounded-xl border-2 border-brand-500 px-3.5 py-2.5 text-zinc-900 focus:outline-none focus:border-brand-600 focus:ring-4 focus:ring-brand-500/20 transition-colors shadow-sm aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20" />
                                    </div>
                                    @error("inputs.{$id}.amount")
                                        <p id="category-error-{{ $id }}" class="text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Error summary --}}
            @php($formError = $errors->first('submit') ?: $errors->first('totalIncome'))
            @if ($formError)
                <div class="p-4 text-sm text-red-800 bg-red-100 rounded-xl border border-red-200 flex items-start gap-3 shadow-sm"
                    role="alert">
                    <svg class="size-5 shrink-0 mt-0.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                        fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z"
                            clip-rule="evenodd" />
                    </svg>
                    <span
                        class="font-medium leading-relaxed">{{ $formError }}</span>
                </div>
            @endif

            {{-- Spacer for scrolling above the sticky footer (mobile friendly) --}}
            <div class="h-60 min-h-[15rem] shrink-0 w-full sm:hidden"></div>

            <div
                class="fixed bottom-[calc(5.25rem+env(safe-area-inset-bottom))] left-0 right-0 z-20 sm:relative sm:bottom-auto sm:left-auto sm:right-auto sm:z-auto sm:mt-2">
                <div
                    class="bg-white sm:rounded-2xl p-5 sm:p-6 pb-5 sm:pb-6 shadow-[0_-8px_32px_-8px_rgba(0,0,0,0.1)] sm:shadow-md border-t sm:border border-brand-100 flex flex-col gap-4">
                    <div class="flex justify-between items-center px-1 sm:px-2 mb-1">
                        <span class="text-zinc-600 font-semibold text-sm sm:text-base">Total Pemasukan</span>
                        <span
                            class="text-xl sm:text-2xl font-extrabold text-brand-600 tracking-tight whitespace-nowrap">Rp
                            {{ number_format($totalIncome, 0, ',', '.') }}</span>
                    </div>

                    {{-- Submit button with 52px minimum height for touch friendliness --}}
                    <button type="submit"
                        class="w-full min-h-[56px] rounded-2xl text-base font-semibold shadow-md border border-transparent {{ $isEditing ? 'bg-amber-500 hover:bg-amber-600 focus:ring-amber-500/20' : 'bg-brand-600 hover:bg-brand-700 focus:ring-brand-700/20' }} text-white focus:outline-none focus:ring-4 active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                        @if ($isEditing)
                            <svg class="size-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                            </svg>
                            Perbarui Transaksi
                        @else
                            <svg class="size-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                                viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M10.125 2.25h-4.5c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125v-9M10.125 2.25h.375a9 9 0 019 9v.375M10.125 2.25A3.375 3.375 0 0113.5 5.625v1.5c0 .621.504 1.125 1.125 1.125h1.5a3.375 3.375 0 013.375 3.375M9 15l2.25 2.25L15 12" />
                            </svg>
                            Simpan Transaksi
                        @endif
                    </button>
                </div>
            </div>


        @endif
    </form>

    {{-- Duplicate input error modal --}}
    <flux:modal wire:model="showDuplicateError" class="w-full max-w-md">
        <div class="flex flex-col gap-6">
            <div class="flex flex-col items-center justify-center text-center gap-4">
                <div class="size-16 rounded-full bg-red-100 flex items-center justify-center">
                    <svg class="size-8 text-red-600" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <flux:heading size="lg">Input Ganda Ditolak</flux:heading>
                    <flux:subheading class="mt-2 text-zinc-500">
                        Data transaksi untuk periode/tanggal ini sudah pernah diinput.<br>
                        Sistem memblokir input ganda. Silakan edit data yang sudah ada di Rekap Pendapatan.
                    </flux:subheading>
                </div>
            </div>

            <div class="flex justify-center w-full">
                <flux:button variant="primary" wire:click="$set('showDuplicateError', false)"
                    class="w-full sm:w-auto px-8">
                    Mengerti & Tutup
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>

