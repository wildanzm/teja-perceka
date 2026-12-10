<div class="flex h-full w-full flex-col gap-4 sm:gap-6 max-w-full mx-auto pb-10">
    <x-page-header title="Laporan Buku Besar" description="Rincian mutasi transaksi per kode akun." />

    <div class="bg-white p-4 sm:p-6 rounded-xl border border-brand-100 shadow-sm">
        <h2 class="text-base sm:text-lg font-semibold mb-4 text-zinc-900">Filter Laporan</h2>
        {{-- One row on desktop so the whole filter reads at a glance; below lg the
             controls stack because four fields cannot share a phone width. The row
             wraps rather than clipping: under 1280px the semester pair moves down as
             a whole instead of squeezing "Semester 2" out of view. --}}
        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))] sm:gap-4">
            <div class="min-w-0">
                <x-select-field
                    id="gl-account"
                    property="account_id"
                    :seed="$account_id"
                    label="Kode Akun"
                    placeholder="-- Pilih Akun --"
                    :options="$this->accounts->mapWithKeys(fn ($account) => [(string) $account->id => $account->code.' - '.$account->name])->all()"
                    live />
            </div>

            @unless($this->isKepalaUnit)
                <div class="min-w-0">
                    <x-select-field
                        id="gl-unit"
                        property="unit_id"
                        :seed="$unit_id"
                        label="Entitas / Unit Usaha"
                        :options="['bumdes' => 'BUMDes', 'all' => 'Semua Unit Usaha'] + $this->units->pluck('name', 'id')->all()"
                        live />
                </div>
            @endunless

            <div class="min-w-0">
                <x-select-field
                    id="gl-mode"
                    property="mode"
                    :seed="$mode"
                    label="Periode"
                    :options="['monthly' => 'Bulanan', 'semester' => 'Semester', 'yearly' => 'Tahunan']"
                    live />
            </div>

            {{-- Period picker. Each mode renders its own keyed root so the morph
                 swaps the whole control instead of leaving a stale Alpine branch
                 behind. --}}
            @if ($mode === 'monthly')
                <div class="min-w-0" wire:key="gl-picker-monthly">
                    <x-date-field
                        id="gl-period"
                        property="period"
                        :seed="$period"
                        mode="month"
                        label="Bulan"
                        max-today
                        live />
                </div>
            @elseif ($mode === 'semester')
                <div class="min-w-0" wire:key="gl-picker-semester">
                    {{-- One group label above two fields, both aligned on one row. --}}
                    <span id="gl-semester-label" class="mb-1.5 block text-sm font-medium text-zinc-700">Semester</span>
                    <div class="grid min-w-0 grid-cols-[max-content_minmax(0,1fr)] items-end gap-2">
                        <div class="min-w-0">
                            <x-select-field
                                id="gl-semester"
                                property="semester"
                                :seed="$semester"
                                aria-labelledby="gl-semester-label"
                                value-class="whitespace-nowrap"
                                :options="['1' => 'Semester 1'] + (\App\Support\SafeDates::canOpenSemester2() ? ['2' => 'Semester 2'] : [])"
                                live />
                        </div>
                        <div class="min-w-0">
                            <x-date-field
                                id="gl-semester-year"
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
                <div class="min-w-0" wire:key="gl-picker-yearly">
                    <x-date-field
                        id="gl-year"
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

        @if($data['selectedAccount'])
        <div class="bg-white rounded-xl border border-brand-100 shadow-sm overflow-hidden mb-6 pb-6">
            <div class="px-4 sm:px-6 py-4 border-b border-zinc-100 text-center">
                <p class="text-sm font-bold text-zinc-900 uppercase">{{ $entityName }}</p>
                <p class="text-sm font-bold text-zinc-900 uppercase">BUKU BESAR</p>
                <p class="mt-1 text-sm font-semibold text-zinc-600 uppercase">{{ $this->periodLabel }}</p>
                <div class="mt-1 flex items-center justify-between text-sm text-zinc-600">
                    <p>Nama Akun : {{ $data['selectedAccount']->name }}</p>
                    <p>Kode Akun : {{ $data['selectedAccount']->code }}</p>
                </div>
            </div>
            

            <div class="overflow-hidden md:overflow-x-auto">
                <table class="w-full text-sm text-left text-zinc-600">
                    <thead class="text-xs text-zinc-700 uppercase bg-zinc-50 border-b border-zinc-200">
                        <tr>
                            <th scope="col" class="px-5 py-4 whitespace-nowrap">Tanggal</th>
                            <th scope="col" class="px-5 py-4 whitespace-nowrap">Nomor Bukti</th>
                            <th scope="col" class="px-5 py-4 whitespace-nowrap">Keterangan</th>
                            <th scope="col" class="px-5 py-4 text-right whitespace-nowrap">Debit</th>
                            <th scope="col" class="px-5 py-4 text-right whitespace-nowrap">Kredit</th>
                            <th scope="col" class="px-5 py-4 text-right whitespace-nowrap bg-brand-50/50">Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @php
                            $runningBalance = $data['openingBalance'];
                        @endphp
                        
                        @forelse($data['transactions'] as $journal)
                            @php
                                if($data['normalBalance'] === 'debit') {
                                    $runningBalance += $journal->debit - $journal->credit;
                                } else {
                                    $runningBalance += $journal->credit - $journal->debit;
                                }
                            @endphp
                            <tr class="bg-white hover:bg-zinc-50 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap font-medium text-zinc-900">
                                    {{ $journal->transaction_date->translatedFormat('d F Y') }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-zinc-600">
                                    {{ $journal->voucher_number }}
                                </td>
                                <td class="px-5 py-4 min-w-[200px]">
                                    {{ $journal->description }}
                                </td>
                                <td class="px-5 py-4 text-right font-medium whitespace-nowrap {{ $journal->debit > 0 ? 'text-zinc-900' : 'text-zinc-400' }}">
                                    {{ $journal->debit > 0 ? number_format($journal->debit, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-4 text-right font-medium whitespace-nowrap {{ $journal->credit > 0 ? 'text-zinc-900' : 'text-zinc-400' }}">
                                    {{ $journal->credit > 0 ? number_format($journal->credit, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-5 py-4 text-right font-bold whitespace-nowrap bg-brand-50/30 text-brand-700">
                                    {{ number_format($runningBalance, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-zinc-500">
                                    <svg class="size-10 text-zinc-400 mx-auto mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                      <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                    Belum ada data transaksi pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(count($data['transactions']) > 0)
                    <tfoot class="bg-zinc-50 border-t-2 border-zinc-200">
                        <tr>
                            <td colspan="3" class="px-5 py-4 text-right font-bold text-zinc-900">{{ $this->movementLabel }}</td>
                            <td class="px-5 py-4 text-right font-bold text-zinc-900">Rp {{ number_format($data['totalDebit'], 0, ',', '.') }}</td>
                            <td class="px-5 py-4 text-right font-bold text-zinc-900">Rp {{ number_format($data['totalCredit'], 0, ',', '.') }}</td>
                            <td class="px-5 py-4 text-right font-extrabold text-brand-700 bg-brand-50/50">Rp {{ number_format($runningBalance, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
        @else
        <div class="bg-white p-8 rounded-2xl border border-zinc-200 shadow-sm flex flex-col items-center justify-center text-center">
            <div class="size-16 bg-brand-50 rounded-full flex items-center justify-center mb-4">
                <svg class="size-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
            </div>
            <h3 class="text-lg font-bold text-zinc-900">Pilih Kode Akun</h3>
            <p class="text-sm text-zinc-500 mt-1 max-w-sm">Silakan pilih Kode Akun pada filter di atas untuk melihat rincian Buku Besar.</p>
        </div>
        @endif

        @if($this->canPrint && $this->account_id)
            <x-report-actions :preview-url="route('reports.preview', ['report' => 'buku-besar', 'unit' => $unit_id, 'mode' => $mode, 'period' => $period, 'semester' => $semester, 'semester_year' => $semesterYear, 'account' => $account_id])" sticky />
        @endif
    </div>
