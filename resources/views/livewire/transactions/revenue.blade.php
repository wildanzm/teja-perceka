{{-- Income tab --}}
<div class="flex flex-col gap-4 sm:gap-6 min-w-0">

    @php
        $data = $this->reportData;
        $isConsolidated = in_array($unitId, ['bumdes', 'all'], true) || empty($unitId);
        $canEdit = $this->isKepalaUnit && $mode === 'daily' && isset($data['dailyTransactionId']) && $data['dailyTransactionId'];
    @endphp

    {{-- Total income card --}}
    <div class="bg-brand-500 text-white rounded-2xl p-6 sm:p-8 shadow-lg shadow-brand-500/20 border border-brand-400 flex flex-col sm:flex-row sm:items-center justify-between gap-4 min-w-0">
        <div class="min-w-0 w-full">
            <p class="text-brand-100 font-medium text-sm sm:text-base uppercase tracking-wide mb-1 break-words">{{ $data['unit'] }}</p>
            
            @if($data['unitTotalExpense'] > 0)
                <p class="text-xs text-brand-200 uppercase font-medium tracking-wide">Pemasukan Bersih (Net)</p>
                <p class="text-3xl sm:text-4xl font-bold tracking-tight break-words">Rp {{ number_format($data['netIncome'], 0, ',', '.') }}</p>
                
                <div class="mt-4 pt-4 border-t border-brand-400/60 flex flex-col sm:grid sm:grid-cols-2 gap-3 sm:gap-4">
                    <div class="flex justify-between sm:block items-center">
                        <p class="text-xs text-brand-200 uppercase font-medium tracking-wide">Pemasukan Kotor</p>
                        <p class="text-lg sm:text-xl font-bold whitespace-nowrap">Rp {{ number_format($data['totalRevenue'], 0, ',', '.') }}</p>
                    </div>
                    <div class="flex justify-between sm:block items-center">
                        <p class="text-xs text-brand-200 uppercase font-medium tracking-wide">Pengeluaran Unit</p>
                        <p class="text-lg sm:text-xl font-bold text-red-200 whitespace-nowrap">- Rp {{ number_format($data['unitTotalExpense'], 0, ',', '.') }}</p>
                    </div>
                </div>
            @else
                <p class="text-3xl sm:text-4xl font-bold tracking-tight break-words">Rp {{ number_format($data['totalRevenue'], 0, ',', '.') }}</p>
            @endif

            <div class="mt-4 flex flex-wrap gap-2">
                <span class="text-brand-50 text-xs sm:text-sm font-medium bg-brand-600/50 px-3 py-1 rounded-full max-w-full truncate">
                    Periode: {{ $this->periodLabel }}
                </span>
            </div>
        </div>
        <div class="hidden sm:block opacity-20 shrink-0">
            <flux:icon.banknotes class="w-24 h-24" />
        </div>
    </div>

    {{-- Edit button for unit heads (daily mode) --}}
    @if($canEdit)
        <div class="flex justify-end">
            <a href="{{ route('unit.edit-transaction', $data['dailyTransactionId']) }}"
                wire:navigate
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-700 transition-colors hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 shadow-sm">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                    stroke-width="1.8" stroke="currentColor" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                </svg>
                Edit Transaksi Ini
            </a>
        </div>
    @endif

    {{-- Category breakdown --}}
    @if($data['isEmpty'])
        <div class="bg-white rounded-2xl border-2 border-dashed border-zinc-200 p-8 sm:p-12 text-center mt-2 flex flex-col items-center justify-center min-h-[300px] min-w-0">
            <div class="bg-zinc-100 text-zinc-400 p-4 rounded-full mb-4 inline-block">
                <flux:icon.document-magnifying-glass class="w-8 h-8" />
            </div>
            <h3 class="text-lg font-bold text-zinc-900 mb-2">Belum Ada Transaksi</h3>
            <p class="text-zinc-500 text-sm max-w-md mx-auto mb-6">{{ $data['emptyMessage'] }}</p>
            @if($this->isKepalaUnit)
                <flux:button variant="primary" icon="plus" href="{{ route('unit.record-transaction') }}">
                    Catat Pendapatan Baru
                </flux:button>
            @endif
        </div>
    @else
        <div class="mt-2 min-w-0">
            @php
                $groupedRows = collect($data['categoryRows'])->groupBy('unitName');
            @endphp

            @foreach($groupedRows as $unitName => $rows)
                <div class="mb-8 min-w-0">
                    @if($isConsolidated)
                        <div class="flex items-center gap-2 mb-4 px-1 min-w-0">
                            <flux:icon.building-storefront class="w-5 h-5 text-zinc-400 shrink-0" />
                            <h3 class="text-base font-bold text-zinc-800 uppercase tracking-wide truncate">{{ $unitName }}</h3>
                            <div class="flex-grow h-px bg-zinc-200 ml-2"></div>
                        </div>
                    @else
                        <h3 class="text-base font-bold text-zinc-800 uppercase tracking-wide mb-4 px-1">Rincian Kategori</h3>
                    @endif

                    <div class="grid grid-cols-1 gap-3 sm:gap-4 min-w-0">
                        @foreach($rows as $row)
                            <div class="bg-white rounded-xl border border-zinc-200 p-4 sm:p-5 shadow-sm flex flex-row items-center justify-between hover:border-brand-300 hover:shadow-md transition-all gap-4 min-w-0">
                                <div class="flex flex-col gap-1 flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-bold text-zinc-900 text-base break-words">{{ $row['category'] }}</p>
                                        @if($isConsolidated)
                                            <span class="text-[11px] font-semibold text-brand-700 bg-brand-50 px-2 py-0.5 rounded-md border border-brand-200 shrink-0">
                                                {{ $row['unitName'] }}
                                            </span>
                                        @endif
                                    </div>
                                    @if(in_array($row['type'], \App\Enums\CategoryType::quantityValues(), true))
                                        <div class="flex flex-wrap items-center gap-1.5 text-sm text-zinc-500 font-medium min-w-0">
                                            <span class="bg-zinc-100 text-zinc-600 px-2 py-0.5 rounded-md border border-zinc-200 shrink-0">{{ number_format($row['totalQuantity'], 0, ',', '.') }}</span>
                                            <span class="shrink-0">&times;</span>
                                            <span class="shrink-0">Rp {{ number_format($row['unit_price'], 0, ',', '.') }}</span>
                                        </div>
                                    @else
                                        <div class="inline-flex">
                                            <span class="bg-zinc-100 text-zinc-500 px-2.5 py-0.5 rounded-md border border-zinc-200 text-xs font-semibold uppercase tracking-wider truncate">
                                                {{ $row['type'] === 'flat' ? 'Tarif Flat' : 'Manual / Bebas' }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="font-extrabold text-brand-700 text-lg sm:text-xl tracking-tight">Rp {{ number_format($row['subtotal'], 0, ',', '.') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>

