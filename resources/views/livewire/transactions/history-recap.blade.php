<div class="flex h-full w-full flex-col gap-4 sm:gap-6 max-w-full mx-auto pb-10 min-w-0">

    <x-page-header
        :title="$view === 'journal' ? 'Jurnal Umum' : 'Rekap Transaksi'"
        :description="$view === 'journal'
            ? 'Seluruh jurnal transaksi beserta akun debit dan kreditnya.'
            : 'Rincian transaksi pendapatan operasional pada periode terpilih.'" />

    @php
        $showEntity = ! auth()->user()->hasRole('kepala_unit');
    @endphp

    {{-- Filter card: the period controls, the journal-only controls when the
         journal page renders, and the full-width search field. --}}
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-zinc-200 shadow-sm flex flex-col gap-5">

        <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]">
            {{-- Entity / unit selector (hidden for unit heads, who are pinned to their unit) --}}
            @if ($showEntity)
            <div class="min-w-0">
                    <x-select-field
                        id="filter-unit"
                        property="unit_id"
                        label="Entitas / Unit Usaha"
                        :seed="$unit_id"
                        :options="['bumdes' => 'BUMDes', 'all' => 'Semua Unit Usaha'] + $this->units->pluck('name', 'id')->all()"
                        live />
                </div>
            @endif

            <div class="min-w-0">
                <x-select-field
                    id="filter-mode"
                    property="mode"
                    label="Periode"
                    :seed="$mode"
                    :options="['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'semester' => 'Semester', 'yearly' => 'Tahunan']"
                    live />
            </div>

            {{-- Period picker. Each mode renders its own keyed root so the morph
                 swaps the whole control instead of leaving a stale Alpine branch
                 behind. --}}
            @if($mode === 'daily')
                <div class="min-w-0" wire:key="hr-picker-daily">
                    <x-date-field
                        id="hr-date"
                        property="transactionDate"
                        :seed="$transactionDate"
                        label="Pilih Tanggal"
                        max-today
                        live />
                </div>
            @elseif($mode === 'weekly')
                <div class="min-w-0" wire:key="hr-picker-weekly">
                    <x-date-field
                        id="hr-week"
                        property="week"
                        :seed="$week"
                        mode="week"
                        label="Pilih Minggu"
                        max-today
                        live />
                </div>
            @elseif($mode === 'monthly')
                <div class="min-w-0" wire:key="hr-picker-monthly">
                    <x-date-field
                        id="hr-month"
                        property="month"
                        :seed="$month"
                        label="Pilih Bulan"
                        mode="month"
                        max-today
                        live />
                </div>
            @elseif($mode === 'semester')
                <div class="min-w-0" wire:key="hr-picker-semester">
                    <span id="filter-semester-label" class="mb-1.5 block text-sm font-medium text-zinc-700">Semester</span>
                    <div class="grid min-w-0 grid-cols-[max-content_minmax(0,1fr)] items-end gap-2">
                        <div class="min-w-0">
                            <x-select-field
                                id="filter-semester"
                                property="semester"
                                :seed="$semester"
                                aria-labelledby="filter-semester-label"
                                value-class="whitespace-nowrap"
                                :options="['1' => 'Semester 1'] + (\App\Support\SafeDates::canOpenSemester2() ? ['2' => 'Semester 2'] : [])"
                                live />
                        </div>
                        <div class="min-w-0">
                            <x-date-field
                                id="filter-semester-year"
                                property="semesterYear"
                                :seed="$semesterYear"
                                mode="year"
                                aria-label="Tahun semester"
                                live
                                max-today />
                        </div>
                    </div>
                </div>
            @elseif($mode === 'yearly')
                <div class="min-w-0" wire:key="hr-picker-yearly">
                    <x-date-field
                        id="filter-year"
                        property="year"
                        :seed="$year"
                        label="Pilih Tahun"
                        mode="year"
                        live
                        max-today />
                </div>
            @endif

            {{-- Journal-only controls share the filter row with the period controls. --}}
            @if ($view === 'journal')
                <div class="min-w-0">
                    <x-select-field
                        id="filter-sort"
                        property="sortOption"
                        label="Urutkan"
                        :seed="$sortOption"
                        :options="['transaction_date-asc' => 'Tanggal · Terlama', 'transaction_date-desc' => 'Tanggal · Terbaru', 'voucher_number-asc' => 'Bukti · A–Z', 'voucher_number-desc' => 'Bukti · Z–A']"
                        live />
                </div>
                <div class="min-w-0">
                    <x-select-field
                        id="filter-view"
                        property="viewMode"
                        label="Tampilan"
                        :seed="$viewMode"
                        :options="['summary' => 'Ringkas', 'detailed' => 'Rinci']"
                        live />
                </div>
            @endif
        </div>

        @if ($view === 'journal')
            <div class="flex flex-col gap-1.5">
                <label for="input-cari-jurnal" class="text-sm font-medium text-zinc-700">Cari Transaksi</label>
                <div class="relative">
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 size-4 text-zinc-500 pointer-events-none"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari keterangan, bukti, kode, atau nama akun..."
                        id="input-cari-jurnal"
                        maxlength="100"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border-2 border-zinc-200 text-sm text-zinc-900 placeholder:text-zinc-500 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors"
                    >
                </div>
            </div>
        @endif
    </div>

    @if ($view === 'journal')
        <livewire:transactions.journal
            :unitId="$unit_id"
            :mode="$mode"
            :transactionDate="$transactionDate"
            :week="$week"
            :month="$month"
            :semester="$semester"
            :semesterYear="$semesterYear"
            :year="$year"
            :sortField="$sortField"
            :sortDirection="$sortDirection"
            :viewMode="$viewMode"
            :search="$search"
            wire:key="jurnal-umum-{{ $unit_id }}-{{ $mode }}-{{ $transactionDate }}-{{ $week }}-{{ $month }}-{{ $semester }}-{{ $semesterYear }}-{{ $year }}-{{ $sortField }}-{{ $sortDirection }}-{{ $viewMode }}"
        />
    @else
        <livewire:transactions.revenue
            :unitId="$unit_id"
            :mode="$mode"
            :transactionDate="$transactionDate"
            :week="$week"
            :month="$month"
            :semester="$semester"
            :semesterYear="$semesterYear"
            :year="$year"
            wire:key="rekap-transaksi-{{ $unit_id }}-{{ $mode }}-{{ $transactionDate }}-{{ $week }}-{{ $month }}-{{ $semester }}-{{ $semesterYear }}-{{ $year }}"
        />
    @endif

</div>
