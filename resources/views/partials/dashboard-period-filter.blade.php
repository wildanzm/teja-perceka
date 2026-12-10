@php
    // Mirrors the semester options used by the other period filters.
    $semesterOptions = ['1' => 'Semester 1']
        + (\App\Support\SafeDates::canOpenSemester2() ? ['2' => 'Semester 2'] : []);
@endphp

{{-- Period mode plus its own picker, so a dashboard can look at any week,
     month, semester, or year instead of only the current one. --}}
<div class="bg-white rounded-2xl border border-zinc-200 shadow-sm p-3 sm:p-4 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-end">
        <div class="min-w-0 lg:w-44">
            <x-select-field
                id="dashboard-period"
                property="period"
                label="Periode"
                :seed="$period"
                :options="['mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'semester' => 'Semester', 'tahunan' => 'Tahunan']"
                live />
        </div>

        @if ($period === 'mingguan')
            <div class="min-w-0 lg:w-72" wire:key="dashboard-picker-daily">
                <x-date-field
                    id="dashboard-period-date"
                    property="periodDate"
                    :seed="$filterDate"
                    mode="week"
                    label="Minggu"
                    live />
            </div>
        @elseif ($period === 'bulanan')
            <div class="min-w-0 lg:w-56" wire:key="dashboard-picker-monthly">
                <x-date-field
                    id="dashboard-period-month"
                    property="periodMonth"
                    :seed="$filterMonth"
                    mode="month"
                    label="Bulan"
                    live />
            </div>
        @elseif ($period === 'semester')
            <div class="min-w-0" wire:key="dashboard-picker-semester">
                <span id="dashboard-semester-label" class="mb-1.5 block text-sm font-medium text-zinc-700">Semester</span>
                <div class="grid min-w-0 grid-cols-[max-content_minmax(0,1fr)] items-end gap-2">
                    <div class="min-w-0">
                        <x-select-field
                            id="dashboardSemester"
                            property="periodSemester"
                            :seed="$filterSemester"
                            aria-labelledby="dashboard-semester-label"
                            value-class="whitespace-nowrap"
                            :options="$semesterOptions"
                            live />
                    </div>
                    <div class="min-w-0 lg:w-36">
                        <x-date-field
                            id="dashboard-period-semester-year"
                            property="periodSemesterYear"
                            :seed="$filterSemesterYear"
                            mode="year"
                            aria-label="Tahun semester"
                            live />
                    </div>
                </div>
            </div>
        @elseif ($period === 'tahunan')
            <div class="min-w-0 lg:w-40" wire:key="dashboard-picker-yearly">
                <x-date-field
                    id="dashboard-period-year"
                    property="periodYear"
                    :seed="$filterYear"
                    mode="year"
                    label="Tahun"
                    live />
            </div>
        @endif
    </div>

    <div class="flex items-center gap-2.5 min-w-0 px-1 sm:px-0">
        <span class="size-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
            </svg>
        </span>
        <p class="min-w-0 text-sm leading-5 text-zinc-700 [overflow-wrap:break-word]">
            <span class="font-semibold text-zinc-900">{{ $periodLabel }}</span> &middot; {{ $periodRange }}
        </p>
    </div>
</div>
