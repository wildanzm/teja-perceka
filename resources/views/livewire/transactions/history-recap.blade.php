<div class="flex h-full w-full flex-col gap-4 sm:gap-6 max-w-full mx-auto pb-10 min-w-0">

    <x-page-header
        :title="$tab === 'journal' ? 'Jurnal Umum' : 'Rekap Pendapatan'"
        :description="$tab === 'journal'
            ? 'Seluruh jurnal transaksi beserta akun debit dan kreditnya.'
            : 'Rincian pendapatan operasional beserta rekap per periode.'" />

    {{-- Filter section --}}
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-zinc-200 shadow-sm flex flex-col gap-5">


        {{-- One row on desktop, matching the report pages; below md the controls stack.
             Wrapping is allowed because the semester pair cannot shrink past its two
             fields, and a clipped value would hide the active period. --}}
        <div class="flex flex-col gap-4 md:flex-row md:flex-wrap md:items-end md:gap-x-3 md:gap-y-4">
            {{-- Entity / Unit selector (for non-unit-heads only) --}}
            @unless(auth()->user()->hasRole('kepala_unit'))
                <div class="flex w-full min-w-0 flex-col gap-1.5 md:w-auto md:flex-1 md:min-w-36">
                    <label class="text-sm font-medium text-zinc-700">Entitas / Unit Usaha</label>
                    <select wire:model.live.debounce.250ms="unit_id"
                        class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm leading-5 h-11 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors font-medium cursor-pointer">
                        <option value="bumdes">BUMDes</option>
                        <option value="all">Semua Unit Usaha</option>
                        <optgroup label="Per Unit Usaha">
                            @foreach($this->units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
            @endunless

            {{-- Every select needs room for its longest option plus the native arrow,
                 so each column keeps a readable minimum and the row wraps before any
                 value gets clipped. --}}
            <div class="flex w-full min-w-0 flex-col gap-1.5 md:w-auto md:flex-1 md:min-w-36">
                <label class="text-sm font-medium text-zinc-700">Periode</label>
                <select wire:model.live.debounce.250ms="mode"
                    class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm leading-5 h-11 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors cursor-pointer">
                    <option value="daily">Harian</option>
                    <option value="weekly">Mingguan</option>
                    <option value="monthly">Bulanan</option>
                    <option value="semester">Semester</option>
                    <option value="yearly">Tahunan</option>
                </select>
            </div>

            {{-- Date/period picker. The label and the fields live in one column so the
                 group keeps the row's baseline; in semester mode the pair takes its
                 own content width instead of splitting the leftover flex space. --}}
            <div class="flex w-full min-w-0 flex-col gap-1.5 {{ $mode === 'semester' ? 'md:w-auto md:flex-none' : 'md:w-auto md:flex-1 md:min-w-40' }}">
                <label class="text-sm font-medium text-zinc-700">
                    @if($mode === 'daily') Pilih Tanggal
                    @elseif($mode === 'weekly') Pilih Minggu
                    @elseif($mode === 'monthly') Pilih Bulan
                    @elseif($mode === 'semester') Pilih Semester
                    @elseif($mode === 'yearly') Pilih Tahun
                    @else Pilih Periode
                    @endif
                </label>
                @if($mode === 'daily')
                    <x-date-field
                        id="hr-date"
                        property="transactionDate"
                        max-today
                        live />
                @elseif($mode === 'weekly')
                    <x-date-field
                        id="hr-week"
                        property="week"
                        label-class="hidden"
                        max-today
                        live />
                @elseif($mode === 'monthly')
                    <x-date-field
                        id="hr-month"
                        property="month"
                        mode="month"
                        max-today
                        live />
                @elseif($mode === 'semester')
                    {{-- Each field carries its own width, so a narrow column cannot
                         squeeze the selected value away. --}}
                    <div wire:key="picker-semester" class="flex w-full min-w-0 flex-col gap-2 sm:flex-row md:w-auto md:shrink-0">
                        <select wire:model.live.debounce.250ms="semester" aria-label="Semester"
                            class="w-full min-w-0 rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm leading-5 h-11 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors cursor-pointer sm:w-56">
                            <option value="1">Semester 1 (Jan - Jun)</option>
                            @if (\App\Support\SafeDates::canOpenSemester2())
                                <option value="2">Semester 2 (Jul - Des)</option>
                            @endif
                        </select>
                        <select wire:model.live.debounce.500ms="semesterYear" aria-label="Tahun semester"
                            class="w-full shrink-0 rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm leading-5 h-11 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors cursor-pointer sm:w-24">
                            @for ($year = (int) date('Y'); $year >= (int) date('Y') - 5; $year--)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endfor
                        </select>
                    </div>
                @elseif($mode === 'yearly')
                    <select wire:key="picker-tahunan" wire:model.live.debounce.500ms="year" aria-label="Tahun"
                        class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm leading-5 h-11 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors cursor-pointer">
                        @for ($year = (int) date('Y'); $year >= (int) date('Y') - 5; $year--)
                            <option value="{{ $year }}">{{ $year }}</option>
                        @endfor
                    </select>
                @endif
            </div>

            {{-- Urutkan holds the longest value ("Tanggal · Terlama"): 127px of text plus
                 28px padding and the native arrow need ~185px, so the column is
                 allowed to grow past min-w-40 before the row wraps. --}}
            @if($tab === 'journal')
                <div class="flex w-full min-w-0 flex-col gap-1.5 md:w-auto md:flex-1 md:min-w-48 md:max-w-56">
                    <label class="text-sm font-medium text-zinc-700">Urutkan</label>
                    <select wire:model.live.debounce.250ms="sortOption"
                        class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm leading-5 h-11 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors cursor-pointer">
                        <option value="transaction_date-asc">Tanggal · Terlama</option>
                        <option value="transaction_date-desc">Tanggal · Terbaru</option>
                        <option value="voucher_number-asc">Bukti · A–Z</option>
                        <option value="voucher_number-desc">Bukti · Z–A</option>
                    </select>
                </div>
                <div class="flex w-full min-w-0 flex-col gap-1.5 md:w-auto md:flex-1 md:min-w-28 md:max-w-48">
                    <label class="text-sm font-medium text-zinc-700">Tampilan</label>
                    <select wire:model.live.debounce.250ms="viewMode"
                        class="w-full rounded-xl border-2 border-zinc-200 text-zinc-900 px-3.5 py-2.5 text-sm leading-5 h-11 shadow-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors cursor-pointer">
                        <option value="summary">Ringkas</option>
                        <option value="detailed">Rinci</option>
                    </select>
                </div>
            @endif
        </div>

        @if($tab === 'journal')
            <div class="flex flex-col gap-1.5">
                <label for="input-cari-jurnal" class="text-sm font-medium text-zinc-700">Cari Transaksi</label>
                <div class="relative">
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 size-4 text-zinc-400 pointer-events-none"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari keterangan, bukti, kode, atau nama akun..."
                        id="input-cari-jurnal"
                        maxlength="100"
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border-2 border-zinc-200 text-sm text-zinc-900 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none transition-colors"
                    >
                </div>
            </div>
        @endif
    </div>

    {{-- Tabs --}}
    <div class="grid grid-cols-2 border-b border-zinc-200">
        <button wire:click="$set('tab', 'revenue')" aria-pressed="{{ $tab === 'revenue' ? 'true' : 'false' }}"
                class="pb-3 px-1 text-sm font-semibold transition-colors border-b-2 whitespace-nowrap text-center focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/20 rounded-t-lg {{ $tab === 'revenue' ? 'border-brand-500 text-brand-700' : 'border-transparent text-zinc-500 hover:text-zinc-700 hover:border-zinc-300' }}">
            Pendapatan
        </button>
        <button wire:click="$set('tab', 'journal')" aria-pressed="{{ $tab === 'journal' ? 'true' : 'false' }}"
                class="pb-3 px-1 text-sm font-semibold transition-colors border-b-2 whitespace-nowrap text-center focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/20 rounded-t-lg {{ $tab === 'journal' ? 'border-brand-500 text-brand-700' : 'border-transparent text-zinc-500 hover:text-zinc-700 hover:border-zinc-300' }}">
            Jurnal Umum
        </button>
    </div>

    {{-- Tab content --}}
    <div class="mt-2 min-w-0">
        @if($tab === 'revenue')
            <livewire:transactions.revenue-tab 
                :unitId="$unit_id"
                :mode="$mode"
                :transactionDate="$transactionDate"
                :week="$week"
                :month="$month"
                :semester="$semester"
                :semesterYear="$semesterYear"
                :year="$year" 
                wire:key="tab-pendapatan-{{ $unit_id }}-{{ $mode }}-{{ $transactionDate }}-{{ $week }}-{{ $month }}-{{ $semester }}-{{ $semesterYear }}-{{ $year }}"
            />
        @elseif($tab === 'journal')
            <livewire:transactions.journal-tab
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
                wire:key="tab-jurnal-{{ $unit_id }}-{{ $mode }}-{{ $transactionDate }}-{{ $week }}-{{ $month }}-{{ $semester }}-{{ $semesterYear }}-{{ $year }}-{{ $sortField }}-{{ $sortDirection }}-{{ $viewMode }}"
            />
        @endif
    </div>

</div>
