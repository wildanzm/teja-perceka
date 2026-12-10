<div class="flex h-full w-full flex-col gap-4 sm:gap-6 max-w-full mx-auto pb-10 min-w-0">

    <x-page-header title="Pendapatan" description="Rincian pendapatan operasional berdasarkan kategori transaksi." />

    {{-- Filter section --}}
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-zinc-200 shadow-sm flex flex-col gap-5">
        
        @unless($this->isKepalaUnit)
            <div class="w-full min-w-0 sm:max-w-[24rem]">
                <x-select-field
                    id="rev-unit"
                    property="unit_id"
                    label="Unit Usaha"
                    :seed="$unit_id"
                    nullable
                    :options="['' => 'Semua Unit'] + $this->units->pluck('name', 'id')->all()"
                    live />
            </div>
        @endunless

        <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))] sm:gap-5">
            {{-- Mode selector --}}
            <div class="min-w-0">
                <x-select-field
                    id="rev-mode"
                    property="mode"
                    label="Periode"
                    :seed="$mode"
                    :options="($this->isDailyDisabled ? [] : ['daily' => 'Harian']) + ['weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'semester' => 'Semester', 'yearly' => 'Tahunan']"
                    live />
            </div>

            {{-- Period picker. Each mode renders its own keyed root so the morph
                 swaps the whole control instead of leaving a stale Alpine branch
                 behind. --}}
            @if($mode === 'daily')
                <div class="min-w-0" wire:key="rev-picker-daily">
                    <x-date-field
                        id="rev-date"
                        property="transactionDate"
                        :seed="$transactionDate"
                        label="Pilih Tanggal"
                        max-today
                        live />
                </div>
            @elseif($mode === 'weekly')
                <div class="min-w-0" wire:key="rev-picker-weekly">
                    @php $isWeekly = $this->selectedUnit && $this->selectedUnit->input_frequency === 'weekly'; @endphp
                    @if($isWeekly)
                        <x-select-field
                            id="rev-week"
                            property="week"
                            :seed="$week"
                            label="Pilih Minggu"
                            :options="$this->availableWeeks->isEmpty()
                                ? ['' => 'Belum ada input']
                                : $this->availableWeeks->mapWithKeys(fn ($week) => [$week->transaction_date->format('Y-m-d') => $week->transaction_date->translatedFormat('d M').' - '.$week->end_date->translatedFormat('d M Y')])->all()"
                            live />
                    @else
                        <x-date-field
                            id="rev-week-picker"
                            property="week"
                            :seed="$week"
                            mode="week"
                            label="Pilih Minggu"
                            max-today
                            live />
                    @endif
                </div>
            @elseif($mode === 'monthly')
                <div class="min-w-0" wire:key="rev-picker-monthly">
                    <x-date-field
                        id="rev-month"
                        property="month"
                        :seed="$month"
                        mode="month"
                        label="Pilih Bulan"
                        max-today
                        live />
                </div>
            @elseif($mode === 'semester')
                <div class="min-w-0" wire:key="rev-picker-semester">
                    <div class="grid min-w-0 grid-cols-[max-content_minmax(0,1fr)] items-end gap-2">
                        <div class="min-w-0">
                            <x-select-field
                                id="revenue-semester"
                                property="semester"
                                :seed="$semester"
                                label="Semester"
                                value-class="whitespace-nowrap"
                                :options="['1' => 'Semester 1'] + (\App\Support\SafeDates::canOpenSemester2() ? ['2' => 'Semester 2'] : [])"
                                live />
                        </div>
                        <div class="min-w-0">
                            <x-date-field
                                id="revenue-semester-year"
                                property="semesterYear"
                                :seed="$semesterYear"
                                mode="year"
                                label="Tahun"
                                live
                                max-today />
                        </div>
                    </div>
                </div>
            @elseif($mode === 'yearly')
                <div class="min-w-0" wire:key="rev-picker-yearly">
                    <x-date-field
                        id="rev-year"
                        property="year"
                        :seed="$year"
                        mode="year"
                        label="Pilih Tahun"
                        max-today
                        live />
                </div>
            @endif
        </div>
    </div>

    @php
        $data = $this->reportData;
        $isKonsolidasi = is_null($this->unit_id);
    @endphp

    {{-- Total income card (large summary) --}}
    <div class="bg-brand-500 text-white rounded-2xl p-6 sm:p-8 shadow-lg shadow-brand-500/20 border border-brand-400 flex flex-col sm:flex-row sm:items-center justify-between gap-4 min-w-0">
        <div class="min-w-0 w-full">
            <p class="text-brand-100 font-medium text-sm sm:text-base uppercase tracking-wide mb-1 break-words">{{ $data['unit'] }}</p>
            <p class="text-3xl sm:text-4xl font-bold tracking-tight break-words">Rp {{ number_format($data['totalRevenue'], 0, ',', '.') }}</p>
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="text-brand-50 text-xs sm:text-sm font-medium bg-brand-600/50 px-3 py-1 rounded-full max-w-full truncate">
                    Periode: {{ $this->periodLabel }}
                </span>
            </div>
        </div>
        <div class="hidden sm:block opacity-20 shrink-0">
            <svg class="w-24 h-24" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a68.25 68.25 0 0 0-6.75.354m-3 1.146H3.75m2.25-7.5h10.5m-10.5 3h10.5" />
            </svg>
        </div>
    </div>

    {{-- Category breakdown --}}
    @if($data['isEmpty'])
        <div class="bg-white rounded-2xl border-2 border-dashed border-zinc-200 p-8 sm:p-12 text-center mt-2 flex flex-col items-center justify-center min-h-[300px] min-w-0">
            <div class="bg-zinc-100 text-zinc-400 p-4 rounded-full mb-4 inline-block">
                <svg class="w-8 h-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
            </div>
            <h3 class="text-lg font-bold text-zinc-900 mb-2">Belum Ada Transaksi</h3>
            <p class="text-zinc-500 text-sm max-w-md mx-auto mb-6">{{ $data['emptyMessage'] }}</p>
            @if($this->isKepalaUnit)
                <a href="{{ route('unit.record-transaction') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-brand-600 rounded-xl hover:bg-brand-700 transition-colors shadow-sm">
                    <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Catat Pendapatan Baru
                </a>
            @endif
        </div>
    @else
        <div class="mt-2 min-w-0">
            @php
                // Group by unit if consolidation mode
                $groupedRows = collect($data['categoryRows'])->groupBy('unitName');
            @endphp

            @foreach($groupedRows as $unitName => $rows)
                <div class="mb-8 min-w-0">
                    @if($isKonsolidasi)
                        <div class="flex items-center gap-2 mb-4 px-1 min-w-0">
                            <svg class="w-5 h-5 text-zinc-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z" />
                            </svg>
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
                                    <p class="font-bold text-zinc-900 text-base break-words">{{ $row['category'] }}</p>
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

