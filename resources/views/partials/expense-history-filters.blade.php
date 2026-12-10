@php
    // Shared by the admin and unit-head expense views, which only differ in labels.
    $semesterOptions = ['1' => 'Semester 1']
        + (\App\Support\SafeDates::canOpenSemester2() ? ['2' => 'Semester 2'] : []);
@endphp

{{-- Filter controls. Period mode plus its picker share one row; the semester pair
     sits side by side under a single group label so it keeps the same baseline
     as the other controls. Years use a free-form year picker, not a dropdown, so
     no range is hard-coded. --}}
<div class="grid min-w-0 grid-cols-1 gap-4 p-4 bg-white rounded-xl shadow-sm border border-brand-100 sm:grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))]">
    {{-- Mode selector --}}
    <div class="min-w-0">
        <x-select-field
            id="filterMode"
            property="filterMode"
            label="Periode"
            :seed="$filterMode"
            :options="['daily' => 'Harian', 'monthly' => 'Bulanan', 'semester' => 'Semester', 'yearly' => 'Tahunan']"
            live />
    </div>

    {{-- Period picker. Each mode renders its own keyed root so the morph swaps
         the whole control instead of leaving a stale Alpine branch behind. --}}
    @if ($filterMode === 'daily')
        <div class="min-w-0" wire:key="picker-daily">
            <x-date-field
                id="filter-date"
                property="filterDate"
                :seed="$filterDate"
                label="Tanggal"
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
                        :options="$semesterOptions"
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
