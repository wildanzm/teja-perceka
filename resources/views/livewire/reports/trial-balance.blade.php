<div class="flex h-full w-full flex-col gap-4 sm:gap-6 max-w-full mx-auto pb-10">
    <x-page-header title="Neraca Saldo" description="Ringkasan saldo akun untuk memastikan keseimbangan debit & kredit." />

    <div class="bg-white p-4 sm:p-6 rounded-xl border border-brand-100 shadow-sm">
        <h2 class="text-base sm:text-lg font-semibold mb-4 text-zinc-900">Filter Laporan</h2>
        {{-- One row on desktop so the whole filter reads at a glance; below lg the
             controls stack because three fields cannot share a phone width. The row
             wraps rather than clipping, so the semester pair keeps its full text. --}}
        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))] sm:gap-4">
            @unless($this->isKepalaUnit)
                <div class="min-w-0">
                    <x-select-field
                        id="tb-unit"
                        property="unit_id"
                        :seed="$unit_id"
                        label="Entitas / Unit Usaha"
                        :options="['bumdes' => 'BUMDes', 'all' => 'Semua Unit Usaha'] + $this->units->pluck('name', 'id')->all()"
                        live />
                </div>
            @endunless

            <div class="min-w-0">
                <x-select-field
                    id="tb-mode"
                    property="mode"
                    :seed="$mode"
                    label="Mode Periode"
                    :options="['monthly' => 'Bulanan', 'semester' => 'Semester', 'yearly' => 'Tahunan']"
                    live />
            </div>

            {{-- Period picker. Each mode renders its own keyed root so the morph
                 swaps the whole control instead of leaving a stale Alpine branch
                 behind. --}}
            @if ($mode === 'monthly')
                <div class="min-w-0" wire:key="tb-picker-monthly">
                    <x-date-field
                        id="tb-period"
                        property="period"
                        :seed="$period"
                        mode="month"
                        label="Bulan"
                        max-today
                        live />
                </div>
            @elseif ($mode === 'semester')
                <div class="min-w-0" wire:key="tb-picker-semester">
                    {{-- One group label above two fields, both aligned on one row. --}}
                    <span id="tb-semester-label" class="mb-1.5 block text-sm font-medium text-zinc-700">Semester</span>
                    <div class="grid min-w-0 grid-cols-[max-content_minmax(0,1fr)] items-end gap-2">
                        <div class="min-w-0">
                            <x-select-field
                                id="tb-semester"
                                property="semester"
                                :seed="$semester"
                                aria-labelledby="tb-semester-label"
                                value-class="whitespace-nowrap"
                                :options="['1' => 'Semester 1'] + (\App\Support\SafeDates::canOpenSemester2() ? ['2' => 'Semester 2'] : [])"
                                live />
                        </div>
                        <div class="min-w-0">
                            <x-date-field
                                id="tb-semester-year"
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
                <div class="min-w-0" wire:key="tb-picker-yearly">
                    <x-date-field
                        id="tb-year"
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

        @php $data = $this->reportData; @endphp

        <div class="bg-white rounded-xl border border-brand-100 shadow-sm overflow-hidden mb-6 pb-6">
            <div class="px-4 sm:px-6 py-4 border-b border-zinc-100 text-center">
                <p class="text-sm font-bold text-zinc-900 uppercase">{{ $entityName }}</p>
                <p class="text-sm font-bold text-zinc-900 uppercase">NERACA SALDO</p>
                <p class="mt-1 text-sm font-semibold text-zinc-600 uppercase">{{ $this->periodLabel }}</p>
            </div>

            <div class="flex flex-col md:flex-row w-full text-sm text-zinc-700">
                {{-- ASSETS SIDE --}}
                <div class="w-full md:w-1/2 md:border-r border-zinc-300 flex flex-col">
                    <div class="bg-zinc-200/60 py-2 text-center font-bold border-b border-zinc-300 uppercase tracking-widest text-zinc-900">Aktiva</div>
                    <div class="flex-1 overflow-x-auto">
                        <table class="w-full min-w-[300px]">
                            <tbody>
                                <!-- Current assets -->
                                <tr class="bg-zinc-50 border-b border-zinc-200">
                                    <td class="px-3 py-2 font-bold text-xs" colspan="3">1-1000 AKTIVA LANCAR</td>
                                </tr>
                                @foreach($data['currentAssets'] as $item)
                                <tr class="border-b border-zinc-100 border-dashed hover:bg-zinc-50 transition-colors">
                                    <td class="px-3 py-1.5 w-[15%] min-w-[50px] text-xs text-zinc-500 whitespace-nowrap">{{ $item->code }}</td>
                                    <td class="px-3 py-1.5 w-[55%] font-medium text-zinc-800">{{ $item->name }}</td>
                                    <td class="px-3 py-1.5 w-[30%] text-right font-medium whitespace-nowrap {{ $item->balance == 0 ? 'text-zinc-400' : 'text-zinc-900' }}">
                                        {{ $item->balance == 0 ? '-' : number_format($item->balance, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach
                                <tr class="bg-zinc-100/50 border-y border-zinc-300">
                                    <td class="px-3 py-2 font-bold text-center text-xs sm:text-sm" colspan="2">JUMLAH AKTIVA LANCAR</td>
                                    <td class="px-3 py-2 text-right font-bold whitespace-nowrap">{{ number_format($data['totalCurrentAssets'], 0, ',', '.') }}</td>
                                </tr>
                                
                                <!-- Non-current assets -->
                                <tr class="bg-zinc-50 border-b border-zinc-200">
                                    <td class="px-3 py-2 font-bold text-xs" colspan="3">1-2000 AKTIVA TIDAK LANCAR</td>
                                </tr>
                                @foreach($data['fixedAssets'] as $item)
                                <tr class="border-b border-zinc-100 border-dashed hover:bg-zinc-50 transition-colors">
                                    <td class="px-3 py-1.5 w-[15%] min-w-[50px] text-xs text-zinc-500 whitespace-nowrap">{{ $item->code }}</td>
                                    <td class="px-3 py-1.5 w-[55%] font-medium text-zinc-800">{{ $item->name }}</td>
                                    <td class="px-3 py-1.5 w-[30%] text-right font-medium whitespace-nowrap {{ $item->balance == 0 ? 'text-zinc-400' : 'text-zinc-900' }}">
                                            {{ $item->balance == 0 ? '-' : number_format($item->balance, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach
                                <tr class="bg-zinc-100/50 border-y border-zinc-300">
                                    <td class="px-3 py-2 font-bold text-center text-xs sm:text-sm" colspan="2">JUMLAH AKTIVA TETAP</td>
                                    <td class="px-3 py-2 text-right font-bold whitespace-nowrap">{{ number_format($data['totalFixedAssets'], 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    {{-- TOTAL ASSETS pinned to the bottom with margin-top auto to stay aligned --}}
                    <div class="mt-auto border-t-2 border-zinc-400 bg-zinc-200/60 text-zinc-900">
                        <table class="w-full min-w-[300px]">
                            <tr>
                                <td class="px-3 py-4 font-extrabold text-center uppercase text-sm" style="width: 70%;">TOTAL AKTIVA</td>
                                <td class="px-3 py-4 text-right font-extrabold text-sm whitespace-nowrap" style="width: 30%;">{{ number_format($data['totalAssets'], 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- LIABILITIES & EQUITY SIDE --}}
                <div class="w-full md:w-1/2 flex flex-col border-t-4 md:border-t-0 border-zinc-300 md:border-transparent mt-6 md:mt-0">
                    <div class="bg-zinc-200/60 py-2 text-center font-bold border-b border-zinc-300 uppercase tracking-widest text-zinc-900">Pasiva</div>
                    <div class="flex-1 overflow-x-auto">
                        <table class="w-full min-w-[300px]">
                            <tbody>
                                <!-- Liabilities -->
                                <tr class="bg-zinc-50 border-b border-zinc-200">
                                    <td class="px-3 py-2 font-bold text-xs" colspan="3">2-0000 KEWAJIBAN</td>
                                </tr>
                                <tr class="bg-zinc-50/50">
                                    <td class="px-3 py-1.5 font-bold text-xs pl-6" colspan="3">2-1000 KEWAJIBAN JANGKA PENDEK</td>
                                </tr>
                                @foreach($data['currentLiabilities'] as $item)
                                <tr class="border-b border-zinc-100 border-dashed hover:bg-zinc-50 transition-colors">
                                    <td class="px-3 py-1.5 w-[15%] min-w-[50px] text-xs text-zinc-500 whitespace-nowrap pl-6">{{ $item->code }}</td>
                                    <td class="px-3 py-1.5 w-[55%] font-medium text-zinc-800">{{ $item->name }}</td>
                                    <td class="px-3 py-1.5 w-[30%] text-right font-medium whitespace-nowrap {{ $item->balance == 0 ? 'text-zinc-400' : 'text-zinc-900' }}">
                                        {{ $item->balance == 0 ? '-' : number_format($item->balance, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach
                                
                                <tr class="bg-zinc-50/50">
                                    <td class="px-3 py-1.5 font-bold text-xs pl-6" colspan="3">2-2000 KEWAJIBAN JANGKA PANJANG</td>
                                </tr>
                                @foreach($data['longTermLiabilities'] as $item)
                                <tr class="border-b border-zinc-100 border-dashed hover:bg-zinc-50 transition-colors">
                                    <td class="px-3 py-1.5 w-[15%] min-w-[50px] text-xs text-zinc-500 whitespace-nowrap pl-6">{{ $item->code }}</td>
                                    <td class="px-3 py-1.5 w-[55%] font-medium text-zinc-800">{{ $item->name }}</td>
                                    <td class="px-3 py-1.5 w-[30%] text-right font-medium whitespace-nowrap {{ $item->balance == 0 ? 'text-zinc-400' : 'text-zinc-900' }}">
                                        {{ $item->balance == 0 ? '-' : number_format($item->balance, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach

                                <tr class="bg-zinc-100/50 border-y border-zinc-300">
                                    <td class="px-3 py-2 font-bold text-center text-xs sm:text-sm" colspan="2">JUMLAH KEWAJIBAN</td>
                                    <td class="px-3 py-2 text-right font-bold whitespace-nowrap">{{ number_format($data['totalLiabilities'], 0, ',', '.') }}</td>
                                </tr>
                                
                                <!-- Equity -->
                                <tr class="bg-zinc-50 border-b border-zinc-200">
                                    <td class="px-3 py-2 font-bold text-xs" colspan="3">3-0000 EKUITAS</td>
                                </tr>
                                @foreach($data['equity'] as $item)
                                <tr class="border-b border-zinc-100 border-dashed hover:bg-zinc-50 transition-colors">
                                    <td class="px-3 py-1.5 w-[15%] min-w-[50px] text-xs text-zinc-500 whitespace-nowrap pl-6">{{ $item->code }}</td>
                                    <td class="px-3 py-1.5 w-[55%] font-medium text-zinc-800 {{ $item->name === 'LABA BERSIH' ? 'uppercase' : '' }}">{{ $item->name }}</td>
                                    <td class="px-3 py-1.5 w-[30%] text-right font-medium whitespace-nowrap {{ $item->balance == 0 ? 'text-zinc-400' : 'text-zinc-900' }}">
                                        {{ $item->balance == 0 ? '-' : number_format($item->balance, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach
                                
                                <tr class="bg-zinc-100/50 border-y border-zinc-300">
                                    <td class="px-3 py-2 font-bold text-center text-xs sm:text-sm" colspan="2">JUMLAH EKUITAS</td>
                                    <td class="px-3 py-2 text-right font-bold whitespace-nowrap">{{ number_format($data['totalEquity'], 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    {{-- TOTAL LIABILITIES & EQUITY pinned to the bottom with margin-top auto --}}
                    <div class="mt-auto border-t-2 border-zinc-400 bg-zinc-200/60 text-zinc-900">
                        <table class="w-full min-w-[300px]">
                            <tr>
                                <td class="px-3 py-4 font-extrabold text-center uppercase text-sm" style="width: 70%;">TOTAL PASIVA</td>
                                <td class="px-3 py-4 text-right font-extrabold text-sm whitespace-nowrap" style="width: 30%;">{{ number_format($data['totalLiabilitiesEquity'], 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @if($this->canPrint)
            <x-report-actions :preview-url="route('reports.preview', ['report' => 'neraca-saldo', 'unit' => $unit_id, 'mode' => $mode, 'period' => $period, 'semester' => $semester, 'semester_year' => $semesterYear])" sticky />
        @endif
    </div>
