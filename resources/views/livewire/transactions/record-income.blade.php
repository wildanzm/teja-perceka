<div class="flex flex-col gap-6 max-w-full mx-auto w-full pb-20"
    x-data
    x-effect="document.body.style.overflow = ($wire.showCreateModal || $wire.showEditModal || $wire.showDeleteModal) ? 'hidden' : ''">

    <x-page-header title="Catat Pendapatan" description="Pencatatan pendapatan tambahan dan pendapatan lainnya BUMDes.">
        <x-slot:actions>
            <button type="button" wire:click="openCreateModal"
                class="flex items-center justify-center gap-1.5 text-sm font-semibold text-white bg-brand-600 hover:bg-brand-700 focus:outline-none focus:ring-4 focus:ring-brand-700/20 px-4 py-2.5 rounded-xl transition-all shadow-sm shrink-0">
                <svg class="size-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Pendapatan
            </button>
        </x-slot:actions>
    </x-page-header>

    {{-- Global error --}}
    @error('items')
        <div class="p-4 bg-red-50 border border-red-200 rounded-2xl text-sm text-red-700">
            {{ $message }}
        </div>
    @enderror

    {{-- Income history --}}
    <div class="bg-white rounded-2xl shadow-sm border border-zinc-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-zinc-100 bg-zinc-50">
            <div class="flex flex-col gap-4">
                {{-- Title row --}}
                <div class="flex items-center gap-2">
                    <svg class="size-5 text-zinc-500 shrink-0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                        viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                    </svg>
                    <h2 class="text-base font-semibold text-zinc-800">Riwayat Pendapatan Tambahan</h2>
                </div>

                {{-- Filter controls. Period mode plus its picker share one row; the
                     semester pair sits side by side under a single group label so it
                     stays on the same baseline as the other controls. --}}
                <div class="grid min-w-0 grid-cols-1 gap-4 p-4 bg-white rounded-xl shadow-sm border border-brand-100 sm:grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]">
                    {{-- Mode selector --}}
                    <div class="min-w-0">
                        <x-select-field
                            id="filterMode"
                            property="filterMode"
                            label="Periode"
                            label-class="block text-sm font-medium text-zinc-700 mb-1.5"
                            :seed="$filterMode"
                            :options="['daily' => 'Harian', 'monthly' => 'Bulanan', 'semester' => 'Semester', 'yearly' => 'Tahunan']"
                            live />
                    </div>

                    {{-- Period picker. Each mode renders its own keyed root so the
                         morph swaps the whole control instead of leaving a stale
                         Alpine branch behind. --}}
                    @if ($filterMode === 'daily')
                        <div class="min-w-0" wire:key="picker-daily">
                            <x-date-field
                                id="filter-date"
                                property="filterDate"
                                :seed="$filterDate"
                                label="Tanggal"
                                label-class="block text-sm font-medium text-zinc-700 mb-1.5"
                                live
                                max-today />
                        </div>
                    @elseif($filterMode === 'monthly')
                        <div class="min-w-0" wire:key="picker-monthly">
                            <x-date-field
                                id="filter-month"
                                property="filterMonth"
                                :seed="$filterMonth"
                                mode="month"
                                label="Bulan"
                                label-class="block text-sm font-medium text-zinc-700 mb-1.5"
                                live
                                max-today />
                        </div>
                    @elseif($filterMode === 'semester')
                        <div class="min-w-0" wire:key="picker-semester">
                            <span id="filter-semester-label" class="mb-1.5 block text-sm font-medium text-zinc-700">Semester</span>
                            <div class="grid min-w-0 grid-cols-[max-content_minmax(0,1fr)] items-end gap-2">
                                <div class="min-w-0">
                                    <x-select-field
                                        id="filterSemester"
                                        property="filterSemester"
                                        :seed="$filterSemester"
                                        aria-labelledby="filter-semester-label"
                                        value-class="whitespace-nowrap"
                                        :options="['1' => 'Semester 1'] + (\App\Support\SafeDates::canOpenSemester2() ? ['2' => 'Semester 2'] : [])"
                                        live />
                                </div>
                                <div class="min-w-0">
                                    <x-date-field
                                        id="filter-semester-year"
                                        property="filterSemesterYear"
                                        :seed="$filterSemesterYear"
                                        mode="year"
                                        aria-label="Tahun semester"
                                        live
                                        max-today />
                                </div>
                            </div>
                        </div>
                    @elseif($filterMode === 'yearly')
                        <div class="min-w-0" wire:key="picker-yearly">
                            <x-date-field
                                id="filter-year"
                                property="filterYear"
                                :seed="$filterYear"
                                mode="year"
                                label="Tahun"
                                live
                                max-today />
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Table on desktop --}}
        <div class="overflow-x-auto hidden md:block">
            <table class="w-full">
                <thead class="bg-zinc-50 border-b border-zinc-100">
                    <tr>
                        <th class="py-3 px-4 text-left text-xs font-bold text-zinc-600 uppercase tracking-wider">Tanggal</th>
                        <th class="py-3 px-4 text-left text-xs font-bold text-zinc-600 uppercase tracking-wider">No. Bukti</th>
                        <th class="py-3 px-4 text-left text-xs font-bold text-zinc-600 uppercase tracking-wider">Keterangan</th>
                        <th class="py-3 px-4 text-left text-xs font-bold text-zinc-600 uppercase tracking-wider">Akun</th>
                        <th class="py-3 px-4 text-right text-xs font-bold text-zinc-600 uppercase tracking-wider">Nominal</th>
                        <th class="py-3 px-4 text-center text-xs font-bold text-zinc-600 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($history as $journal)
                        <tr class="hover:bg-zinc-50 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap text-sm text-zinc-700">
                                {{ $journal->transaction_date?->translatedFormat('d M Y') ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="text-xs font-semibold text-zinc-600">{{ $journal->voucher_number }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="text-sm text-zinc-700 line-clamp-2">{{ $journal->description }}</span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-1 rounded-md text-xs font-bold bg-brand-50 text-brand-700 border border-brand-100">
                                        {{ $journal->account?->code ?? '-' }}
                                    </span>
                                    <span class="text-sm text-zinc-600 truncate max-w-[200px]" title="{{ $journal->account?->name ?? '-' }}">
                                        {{ $journal->account?->name ?? '-' }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-right">
                                <span class="text-sm font-bold text-emerald-600">Rp {{ number_format($journal->credit, 0, ',', '.') }}</span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-center">
                                <div class="flex flex-row justify-center gap-1.5 items-center">
                                    <button wire:click="editHistory({{ $journal->id }})"
                                        type="button"
                                        title="Edit"
                                        aria-label="Edit {{ $journal->voucher_number }}"
                                        class="inline-flex items-center justify-center size-7 rounded-lg text-amber-600 bg-amber-50 hover:bg-amber-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                        </svg>
                                    </button>
                                    <button type="button" wire:click="confirmDelete({{ $journal->id }})" title="Hapus"
                                        aria-label="Hapus {{ $journal->voucher_number }}"
                                        class="inline-flex items-center justify-center size-7 rounded-lg text-red-600 bg-red-50 hover:bg-red-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-zinc-500 text-sm">
                                <svg class="size-10 text-zinc-300 mx-auto mb-2" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <p>Belum ada catatan pendapatan tambahan pada periode ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($historyTotal > 0)
                    <tfoot>
                        <tr class="bg-brand-50/40 border-t-2 border-brand-200">
                            <td colspan="4" class="py-3.5 px-4 text-right text-sm font-bold text-zinc-700">Total Pendapatan</td>
                            <td class="py-3.5 px-4 text-right text-base font-extrabold text-emerald-600 whitespace-nowrap">
                                Rp {{ number_format($historyTotal, 0, ',', '.') }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-zinc-100">
            @forelse($history as $journal)
                <div class="p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-zinc-500">{{ $journal->transaction_date?->translatedFormat('d M Y') ?? '-' }}</span>
                        <span class="text-xs font-semibold text-zinc-600">{{ $journal->voucher_number }}</span>
                    </div>
                    <p class="text-sm text-zinc-700 font-medium">{{ $journal->description }}</p>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-brand-50 text-brand-700 border border-brand-100">
                            {{ $journal->account?->code ?? '-' }}
                        </span>
                        <span class="text-xs text-zinc-600 truncate">{{ $journal->account?->name ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-2">
                        <span class="text-sm font-bold text-emerald-600">Rp {{ number_format($journal->credit, 0, ',', '.') }}</span>
                        <div class="flex items-center gap-1.5">
                            <button wire:click="editHistory({{ $journal->id }})"
                                type="button"
                                title="Edit"
                                aria-label="Edit {{ $journal->voucher_number }}"
                                class="inline-flex items-center justify-center size-7 rounded-lg text-amber-600 bg-amber-50 hover:bg-amber-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </button>
                            <button type="button" wire:click="confirmDelete({{ $journal->id }})" title="Hapus"
                                aria-label="Hapus {{ $journal->voucher_number }}"
                                class="inline-flex items-center justify-center size-7 rounded-lg text-red-600 bg-red-50 hover:bg-red-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center text-zinc-500 text-sm">
                    Belum ada catatan pendapatan tambahan pada periode ini.
                </div>
            @endforelse
        </div>

        {{-- Mobile total --}}
        @if ($historyTotal > 0)
            <div class="md:hidden bg-brand-50 border-t border-brand-200 p-4 flex items-center justify-between">
                <span class="text-sm font-bold text-zinc-700">Total Pendapatan</span>
                <span class="text-base font-extrabold text-emerald-600">Rp {{ number_format($historyTotal, 0, ',', '.') }}</span>
            </div>
        @endif
    </div>

    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="create-modal-title"
            @keydown.escape.window="if (!$event.defaultPrevented) $wire.closeCreateModal()">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/40 backdrop-blur-sm" wire:click="closeCreateModal" aria-hidden="true"></div>
                <div class="relative w-full max-w-md bg-white rounded-lg shadow-xl">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-100 bg-zinc-50 rounded-t-lg">
                        <h3 id="create-modal-title" class="text-lg font-semibold text-zinc-900">Tambah Pendapatan BUMDes</h3>
                        <button type="button" wire:click="closeCreateModal"
                            class="inline-flex size-11 shrink-0 -mr-2 items-center justify-center rounded-lg text-zinc-600 hover:bg-zinc-200/80 hover:text-zinc-900 active:bg-zinc-300/80 transition-colors focus:outline-none focus:ring-0 focus-visible:bg-zinc-900 focus-visible:text-white"
                            aria-label="Tutup modal">
                            <svg class="size-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <form wire:submit.prevent="submit" novalidate class="p-6 space-y-5">
                        @error('items')
                            <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700" role="alert">
                                {{ $message }}
                            </div>
                        @enderror

                        <x-date-field
                            id="create-transaction-date"
                            property="transactionDate"
                            :seed="$transactionDate"
                            label="Tanggal"
                            max-today
                            :error="$errors->first('transactionDate')" />

                        <div class="space-y-3">
                            @foreach($items as $index => $item)
                                <div wire:key="income-item-{{ $index }}" class="p-3 border border-zinc-200 rounded-xl space-y-3 bg-zinc-50/50">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-zinc-600 uppercase">Item {{ $index + 1 }}</span>
                                        @if(count($items) > 1)
                                            <button type="button" wire:click="removeItem({{ $index }})"
                                                class="inline-flex size-11 shrink-0 -mr-2 -my-2 items-center justify-center rounded-lg text-zinc-600 hover:bg-red-50 hover:text-red-700 active:bg-red-100 transition-colors focus:outline-none focus:ring-0 focus-visible:bg-red-700 focus-visible:text-white"
                                                aria-label="Hapus item {{ $index + 1 }}">
                                                <svg class="size-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                    <x-select-field
                                        :id="'income-item-account-'.$index"
                                        :property="'items.'.$index.'.account_id'"
                                        :seed="$item['account_id'] ?? ''"
                                        :options="$revenueAccountOptions"
                                        label="Akun Pendapatan"
                                        placeholder="Pilih akun pendapatan"
                                        :error="$errors->first('items.'.$index.'.account_id')" />
                                    <div>
                                        <label for="nominal-{{ $index }}" class="block text-sm font-medium text-zinc-700 mb-1.5">Nominal</label>
                                        <div class="relative">
                                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-zinc-500 font-medium pointer-events-none">Rp</span>
                                            <input type="text" inputmode="numeric" data-rupiah id="nominal-{{ $index }}" wire:model.live.debounce.300ms="items.{{ $index }}.amount" placeholder="0"
                                                aria-invalid="{{ $errors->has("items.{$index}.amount") ? 'true' : 'false' }}"
                                                @error("items.{$index}.amount") aria-describedby="income-item-amount-error-{{ $index }}" @enderror
                                                class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 pl-10 pr-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20" />
                                        </div>
                                        @error("items.{$index}.amount")
                                            <p id="income-item-amount-error-{{ $index }}" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label for="description-{{ $index }}" class="block text-sm font-medium text-zinc-700 mb-1.5">Keterangan</label>
                                        <textarea id="description-{{ $index }}" wire:model="items.{{ $index }}.description" rows="2"
                                            placeholder="Masukkan keterangan pendapatan tambahan"
                                            aria-invalid="{{ $errors->has("items.{$index}.description") ? 'true' : 'false' }}"
                                            @error("items.{$index}.description") aria-describedby="income-item-description-error-{{ $index }}" @enderror
                                            class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors resize-none aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20"></textarea>
                                        @error("items.{$index}.description")
                                            <p id="income-item-description-error-{{ $index }}" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <button type="button" wire:click="addItem"
                            class="w-full sm:w-auto flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-brand-700 bg-brand-50 border border-brand-200 rounded-xl hover:bg-brand-100 focus:outline-none focus:ring-4 focus:ring-brand-700/20 transition-colors">
                            <svg class="size-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Tambah Item
                        </button>

                        <div class="pt-4 border-t border-zinc-100 space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-zinc-700">Total Pendapatan</span>
                                <span class="text-lg font-extrabold text-emerald-600">Rp {{ number_format($totalIncome, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                                <button type="button" wire:click="closeCreateModal"
                                    class="flex-1 sm:flex-none px-5 py-2.5 text-sm font-semibold text-zinc-700 bg-white border border-zinc-300 rounded-xl hover:bg-zinc-50 focus:outline-none focus:ring-4 focus:ring-zinc-300/40 transition-colors">
                                    Batal
                                </button>
                                <button type="submit"
                                    wire:loading.attr="disabled"
                                    wire:target="submit"
                                    class="flex-1 sm:flex-none px-5 py-2.5 text-sm font-semibold text-white bg-brand-600 hover:bg-brand-700 focus:outline-none focus:ring-4 focus:ring-brand-700/20 disabled:opacity-60 disabled:cursor-not-allowed rounded-xl transition-colors shadow-sm">
                                    Simpan Pendapatan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($showEditModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title"
            @keydown.escape.window="if (!$event.defaultPrevented) $wire.closeEditModal()">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/40 backdrop-blur-sm" wire:click="closeEditModal" aria-hidden="true"></div>
                <div class="relative w-full max-w-md bg-white rounded-lg shadow-xl">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-100 bg-zinc-50 rounded-t-lg">
                        <h3 id="edit-modal-title" class="text-lg font-semibold text-zinc-900">Edit Pendapatan BUMDes</h3>
                        <button type="button" wire:click="closeEditModal"
                            class="inline-flex size-11 shrink-0 -mr-2 items-center justify-center rounded-lg text-zinc-600 hover:bg-zinc-200/80 hover:text-zinc-900 active:bg-zinc-300/80 transition-colors focus:outline-none focus:ring-0 focus-visible:bg-zinc-900 focus-visible:text-white"
                            aria-label="Tutup modal">
                            <svg class="size-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <form wire:submit.prevent="updateHistory" novalidate class="p-6 space-y-4">
                        <x-date-field
                            id="edit-transaction-date"
                            property="editDate"
                            :seed="$editDate"
                            label="Tanggal"
                            max-today
                            :error="$errors->first('editDate')" />

                        <x-select-field
                            id="edit-account"
                            property="editAccountId"
                            :seed="$editAccountId"
                            :options="$revenueAccountOptions"
                            label="Akun Pendapatan"
                            placeholder="Pilih akun pendapatan"
                            :error="$errors->first('editAccountId')" />

                        <div>
                            <label for="edit_amount" class="block text-sm font-medium text-zinc-700 mb-1.5">Nominal</label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-zinc-500 font-medium pointer-events-none">Rp</span>
                                <input type="text" inputmode="numeric" data-rupiah id="edit_amount" wire:model.live.debounce.300ms="editAmount"
                                    aria-invalid="{{ $errors->has('editAmount') ? 'true' : 'false' }}"
                                    @error('editAmount') aria-describedby="edit-amount-error" @enderror
                                    class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 pl-10 pr-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20" />
                            </div>
                            @error('editAmount')
                                <p id="edit-amount-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="edit_description" class="block text-sm font-medium text-zinc-700 mb-1.5">Keterangan</label>
                            <textarea id="edit_description" wire:model="editDescription" rows="2"
                                aria-invalid="{{ $errors->has('editDescription') ? 'true' : 'false' }}"
                                @error('editDescription') aria-describedby="edit-description-error" @enderror
                                class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors resize-none aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/20"></textarea>
                            @error('editDescription')
                                <p id="edit-description-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3 pt-3 border-t border-zinc-100">
                            <button type="button" wire:click="closeEditModal"
                                class="flex-1 sm:flex-none px-5 py-2.5 text-sm font-semibold text-zinc-700 bg-white border border-zinc-300 rounded-xl hover:bg-zinc-50 focus:outline-none focus:ring-4 focus:ring-zinc-300/40 transition-colors">
                                Batal
                            </button>
                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="updateHistory"
                                class="flex-1 sm:flex-none px-5 py-2.5 text-sm font-semibold text-white bg-brand-600 hover:bg-brand-700 focus:outline-none focus:ring-4 focus:ring-brand-700/20 disabled:opacity-60 disabled:cursor-not-allowed rounded-xl transition-colors shadow-sm">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($showDeleteModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title"
            @keydown.escape.window="if (!$event.defaultPrevented) $wire.closeDeleteModal()">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/40 backdrop-blur-sm" wire:click="closeDeleteModal" aria-hidden="true"></div>
                <div class="relative w-full max-w-md bg-white rounded-lg shadow-xl p-6 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="size-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                            <svg class="size-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="delete-modal-title" class="text-base font-semibold text-zinc-900">Hapus Data Pendapatan</h3>
                            <p class="text-sm text-zinc-500">Apakah Anda yakin ingin menghapus data pendapatan ini?</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="closeDeleteModal" x-init="$nextTick(() => $el.focus())"
                            class="px-4 py-2 text-sm font-semibold text-zinc-700 bg-white border border-zinc-300 rounded-xl hover:bg-zinc-50 transition-colors">
                            Batal
                        </button>
                        <button type="button" wire:click="executeDelete"
                            class="px-4 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl transition-colors shadow-sm">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
