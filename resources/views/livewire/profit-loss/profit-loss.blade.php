<div class="flex h-full w-full flex-col gap-4 sm:gap-6 max-w-full mx-auto pb-10">

    <x-page-header title="Laporan Laba Rugi" description="Rekap pendapatan dan biaya operasional per periode." />

    {{-- Filter --}}
    <div class="bg-white p-4 sm:p-6 rounded-xl border border-brand-100 shadow-sm">
        <h2 class="text-base sm:text-lg font-semibold mb-4 text-zinc-900">Filter Laporan</h2>
        <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]">

            {{-- Unit selector (non unit-head roles only) --}}
            @unless($this->isKepalaUnit)
                <x-select-field
                    id="pl-unit"
                    property="unit_id"
                    :seed="$unit_id"
                    label="Entitas / Unit Usaha"
                    :options="['bumdes' => 'BUMDes', 'all' => 'Semua Unit Usaha'] + $this->units->pluck('name', 'id')->all()"
                    live />
            @endunless

            {{-- Mode --}}
            <x-select-field
                id="pl-mode"
                property="mode"
                :seed="$mode"
                label="Periode"
                :options="['monthly' => 'Bulanan', 'semester' => 'Semester', 'yearly' => 'Tahunan']"
                live />

            {{-- Period picker. Each mode renders its own keyed root so the morph
                 swaps the whole control instead of leaving a stale Alpine branch
                 behind. --}}
            @if($mode === 'monthly')
                <div class="min-w-0" wire:key="pl-picker-monthly">
                    <x-date-field
                        id="pl-period"
                        property="period"
                        :seed="$period"
                        mode="month"
                        label="Bulan"
                        max-today
                        live />
                </div>
            @elseif($mode === 'semester')
                <div class="min-w-0" wire:key="pl-picker-semester">
                    <span id="pl-semester-label" class="mb-1.5 block text-sm font-medium text-zinc-700">Semester</span>
                    {{-- Semester and year sit on one aligned row; grid-cols-2 keeps both
                         edges flush with the row above. --}}
                    <div class="grid min-w-0 grid-cols-[max-content_minmax(0,1fr)] items-end gap-2">
                        <div class="min-w-0">
                            <x-select-field
                                id="pl-semester"
                                property="semester"
                                :seed="$semester"
                                aria-labelledby="pl-semester-label"
                                value-class="whitespace-nowrap"
                                :options="['1' => 'Semester 1'] + (\App\Support\SafeDates::canOpenSemester2() ? ['2' => 'Semester 2'] : [])"
                                live />
                        </div>
                        <div class="min-w-0">
                            <x-date-field
                                id="pl-semester-year"
                                property="semesterYear"
                                :seed="$semesterYear"
                                mode="year"
                                aria-label="Tahun semester"
                                live
                                max-today />
                        </div>
                    </div>
                </div>
            @else
                <div class="min-w-0" wire:key="pl-picker-yearly">
                    <x-date-field
                        id="pl-year"
                        property="period"
                        :seed="$period"
                        mode="year"
                        label="Tahun"
                        live
                        max-today />
                </div>
            @endif
        </div>
    </div>

    {{-- Report --}}
    @php
        $data = $this->reportData;
        $revenueRows = $data['revenueRows'];
        $totalRevenue = $data['totalRevenue'];
        $cogsRows = $data['cogsRows'];
        $totalHpp = $data['totalHpp'];
        $grossProfit = $data['grossProfit'];
        $expenseRows = $data['expenseRows'];
        $totalExpenses = $data['totalExpenses'];
        $otherRevenueRows = $data['otherRevenueRows'];
        $totalOtherRevenue = $data['totalOtherRevenue'];
        $otherExpenseRows = $data['otherExpenseRows'];
        $totalOtherExpenses = $data['totalOtherExpenses'];
        $netIncome = $data['netIncome'];
    @endphp

    <div class="bg-white rounded-xl border border-brand-100 shadow-sm overflow-hidden mb-6 pb-6">

        {{-- Report sub-header --}}
        <div class="px-4 sm:px-6 py-4 border-b border-zinc-100 text-center">
            <p class="text-sm font-bold text-zinc-900 uppercase">{{ $entityName }}</p>
            <p class="text-sm font-bold text-zinc-900">LABA RUGI</p>
        </div>

        <div class="overflow-hidden md:overflow-x-auto">
            <table class="w-full text-sm text-left text-zinc-700 whitespace-normal md:whitespace-nowrap block md:table">
                <thead class="hidden md:table-header-group text-xs font-bold text-zinc-700 uppercase bg-zinc-50 border-b border-zinc-200">
                    <tr>
                        <th class="px-4 sm:px-6 py-3 w-32">KODE AKUN</th>
                        <th class="px-4 sm:px-6 py-3">NAMA AKUN</th>
                        <th class="px-4 sm:px-6 py-3 text-right w-40">JUMLAH</th>
                        <th class="px-4 sm:px-6 py-3 text-right w-40">TOTAL</th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group">

                    <tr class="block md:table-row bg-zinc-100/50 border-b md:border-none border-zinc-200">
                        <td colspan="4" class="block md:table-cell px-4 sm:px-6 py-3 text-xs font-bold text-zinc-800 uppercase tracking-wider">
                            PENDAPATAN USAHA
                        </td>
                    </tr>
                    @foreach($revenueRows as $row)
                        <tr class="flex flex-col md:table-row border-b border-zinc-100 hover:bg-zinc-50 transition-colors px-4 py-3 md:p-0">
                            <td class="block md:table-cell md:px-6 md:py-3 text-xs text-zinc-500 order-2 md:order-none">{{ $row->code }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-base md:text-sm font-semibold md:font-normal text-zinc-900 order-1 md:order-none mb-1 md:mb-0">{{ $row->name }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-left md:text-right font-bold md:font-medium text-brand-700 md:text-zinc-800 order-3 md:order-none mt-2 md:mt-0 text-base md:text-sm">
                                {{ $row->amount != 0 ? 'Rp '.number_format($row->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="hidden md:table-cell px-4 sm:px-6 py-3"></td>
                        </tr>
                    @endforeach
                    <tr class="flex justify-between items-center md:table-row bg-zinc-50/70 border-t-2 border-zinc-200 px-4 py-3 md:p-0">
                        <td colspan="3" class="hidden md:table-cell md:px-6 md:py-3 font-bold text-zinc-900 uppercase text-xs tracking-wide text-right">
                            JUMLAH PENDAPATAN
                        </td>
                        <td class="block md:hidden md:px-6 md:py-3 font-bold text-zinc-900 uppercase text-xs tracking-wide">
                            JUMLAH PENDAPATAN
                        </td>
                        <td class="block md:table-cell md:px-6 md:py-3 text-right font-bold text-zinc-900">
                            {{ $totalRevenue != 0 ? 'Rp '.number_format($totalRevenue, 0, ',', '.') : '-' }}
                        </td>
                    </tr>

                    <tr class="block md:table-row bg-zinc-100/50 border-b md:border-none border-zinc-200 mt-2 md:mt-0">
                        <td colspan="4" class="block md:table-cell px-4 sm:px-6 py-3 text-xs font-bold text-zinc-800 uppercase tracking-wider">
                            HARGA POKOK PENJUALAN
                        </td>
                    </tr>
                    @foreach($cogsRows as $row)
                        <tr class="flex flex-col md:table-row border-b border-zinc-100 hover:bg-zinc-50 transition-colors px-4 py-3 md:p-0">
                            <td class="block md:table-cell md:px-6 md:py-3 text-xs text-zinc-500 order-2 md:order-none">{{ $row->code }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-base md:text-sm font-semibold md:font-normal text-zinc-900 order-1 md:order-none mb-1 md:mb-0">{{ $row->name }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-left md:text-right font-bold md:font-medium text-brand-700 md:text-zinc-800 order-3 md:order-none mt-2 md:mt-0 text-base md:text-sm">
                                {{ $row->amount != 0 ? 'Rp '.number_format($row->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="hidden md:table-cell px-4 sm:px-6 py-3"></td>
                        </tr>
                    @endforeach
                    <tr class="flex justify-between items-center md:table-row bg-zinc-50/70 border-t-2 border-zinc-200 px-4 py-3 md:p-0">
                        <td colspan="3" class="hidden md:table-cell md:px-6 md:py-3 font-bold text-zinc-900 uppercase text-xs tracking-wide text-right">
                            JUMLAH HPP
                        </td>
                        <td class="block md:hidden md:px-6 md:py-3 font-bold text-zinc-900 uppercase text-xs tracking-wide">
                            JUMLAH HPP
                        </td>
                        <td class="block md:table-cell md:px-6 md:py-3 text-right font-bold text-zinc-900">
                            {{ $totalHpp != 0 ? 'Rp '.number_format($totalHpp, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                    <tr class="flex justify-between items-center md:table-row bg-brand-50/50 border-t border-brand-200 px-4 py-3 md:p-0">
                        <td colspan="3" class="hidden md:table-cell md:px-6 md:py-3 font-bold text-brand-900 uppercase text-xs tracking-wide text-right">
                            LABA KOTOR
                        </td>
                        <td class="block md:hidden md:px-6 md:py-3 font-bold text-brand-900 uppercase text-xs tracking-wide">
                            LABA KOTOR
                        </td>
                        <td class="block md:table-cell md:px-6 md:py-3 text-right font-bold text-brand-900">
                            {{ $grossProfit != 0 ? 'Rp '.number_format($grossProfit, 0, ',', '.') : '-' }}
                        </td>
                    </tr>

                    <tr class="block md:table-row bg-zinc-100/50 border-b md:border-none border-zinc-200 mt-2 md:mt-0">
                        <td colspan="4" class="block md:table-cell px-4 sm:px-6 py-3 text-xs font-bold text-zinc-800 uppercase tracking-wider">
                            BIAYA USAHA
                        </td>
                    </tr>
                    @foreach($expenseRows as $row)
                        <tr class="flex flex-col md:table-row border-b border-zinc-100 hover:bg-zinc-50 transition-colors px-4 py-3 md:p-0">
                            <td class="block md:table-cell md:px-6 md:py-3 text-xs text-zinc-500 order-2 md:order-none">{{ $row->code }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-base md:text-sm font-semibold md:font-normal text-zinc-900 order-1 md:order-none mb-1 md:mb-0">{{ $row->name }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-left md:text-right font-bold md:font-medium text-red-700 md:text-zinc-800 order-3 md:order-none mt-2 md:mt-0 text-base md:text-sm">
                                {{ $row->amount != 0 ? 'Rp '.number_format($row->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="hidden md:table-cell px-4 sm:px-6 py-3"></td>
                        </tr>
                    @endforeach
                    <tr class="flex justify-between items-center md:table-row bg-zinc-50/70 border-t-2 border-zinc-200 px-4 py-3 md:p-0">
                        <td colspan="3" class="hidden md:table-cell md:px-6 md:py-3 font-bold text-zinc-900 uppercase text-xs tracking-wide text-right">
                            JUMLAH BIAYA USAHA
                        </td>
                        <td class="block md:hidden md:px-6 md:py-3 font-bold text-zinc-900 uppercase text-xs tracking-wide">
                            JUMLAH BIAYA USAHA
                        </td>
                        <td class="block md:table-cell md:px-6 md:py-3 text-right font-bold text-zinc-900">
                            {{ $totalExpenses != 0 ? 'Rp '.number_format($totalExpenses, 0, ',', '.') : '-' }}
                        </td>
                    </tr>

                    <tr class="block md:table-row bg-zinc-100/50 border-b md:border-none border-zinc-200 mt-2 md:mt-0">
                        <td colspan="4" class="block md:table-cell px-4 sm:px-6 py-3 text-xs font-bold text-zinc-800 uppercase tracking-wider">
                            PENDAPATAN & BIAYA LAIN-LAIN
                        </td>
                    </tr>
                    @foreach($otherRevenueRows as $row)
                        <tr class="flex flex-col md:table-row border-b border-zinc-100 hover:bg-zinc-50 transition-colors px-4 py-3 md:p-0">
                            <td class="block md:table-cell md:px-6 md:py-3 text-xs text-zinc-500 order-2 md:order-none">{{ $row->code }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-base md:text-sm font-semibold md:font-normal text-zinc-900 order-1 md:order-none mb-1 md:mb-0">{{ $row->name }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-left md:text-right font-bold md:font-medium text-brand-700 md:text-zinc-800 order-3 md:order-none mt-2 md:mt-0 text-base md:text-sm">
                                {{ $row->amount != 0 ? 'Rp '.number_format($row->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="hidden md:table-cell px-4 sm:px-6 py-3"></td>
                        </tr>
                    @endforeach
                    @foreach($otherExpenseRows as $row)
                        <tr class="flex flex-col md:table-row border-b border-zinc-100 hover:bg-zinc-50 transition-colors px-4 py-3 md:p-0">
                            <td class="block md:table-cell md:px-6 md:py-3 text-xs text-zinc-500 order-2 md:order-none">{{ $row->code }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-base md:text-sm font-semibold md:font-normal text-zinc-900 order-1 md:order-none mb-1 md:mb-0">{{ $row->name }}</td>
                            <td class="block md:table-cell md:px-6 md:py-3 text-left md:text-right font-bold md:font-medium text-red-700 md:text-zinc-800 order-3 md:order-none mt-2 md:mt-0 text-base md:text-sm">
                                {{ $row->amount != 0 ? 'Rp '.number_format($row->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="hidden md:table-cell px-4 sm:px-6 py-3"></td>
                        </tr>
                    @endforeach

                    <tr class="flex justify-between items-center md:table-row {{ $netIncome >= 0 ? 'bg-emerald-600' : 'bg-red-600' }} px-4 py-4 md:p-0 mt-4 md:mt-0 rounded-b-xl md:rounded-none">
                        <td colspan="3" class="hidden md:table-cell md:px-6 md:py-4 font-extrabold text-white uppercase tracking-wide text-sm md:text-base text-right">
                            LABA BERSIH
                        </td>
                        <td class="block md:hidden md:px-6 md:py-4 font-extrabold text-white uppercase tracking-wide text-sm md:text-base">
                            LABA BERSIH
                        </td>
                        <td class="block md:table-cell md:px-6 md:py-4 text-right font-extrabold text-white text-lg md:text-base">
                            {{ $netIncome != 0 ? 'Rp '.number_format($netIncome, 0, ',', '.') : '-' }}
                        </td>
                    </tr>

                </tbody>
            </table>
        </div>
        
        {{-- Footer --}}
        @if($showSignature ?? true)
        <div class="mt-8 pt-8 px-4 sm:px-6 flex justify-end">
            <div class="text-center">
                <p class="text-sm text-zinc-700 mb-16">TEJA, {{ $signatureDate }}</p>
                <p class="text-sm font-bold text-zinc-900 uppercase underline underline-offset-4">{{ $signatory }}</p>
                <p class="text-sm text-zinc-600 mt-1">{{ $position }}</p>
            </div>
        </div>
        @endif
    </div>

    @if($this->canPrint)
        <x-report-actions :preview-url="route('reports.preview', ['report' => 'laba-rugi', 'unit' => $unit_id, 'mode' => $mode, 'period' => $period, 'semester' => $semester, 'semester_year' => $semesterYear])" sticky />
    @endif
</div>
