<?php

namespace App\Livewire\Revenue;

use App\Models\BusinessUnit;
use App\Models\DailyTransaction;
use App\Models\TransactionItem;
use App\Support\SafeDates;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Pendapatan')]
class RevenueReport extends Component
{
    public mixed $unit_id = null;

    /** 'daily' | 'weekly' | 'monthly' | 'semester' | 'yearly' */
    public string $mode = 'daily';

    /** Daily mode: specific date, format Y-m-d */
    public string $transactionDate = '';

    /** Weekly mode: Monday of the selected ISO week, format Y-m-d */
    public string $week = '';

    /** Monthly mode: format Y-m */
    public string $month = '';

    /** Semester mode */
    public string $semester = '1';

    public string $semesterYear = '';

    /** Annual mode: format Y */
    public string $year = '';

    public function mount(): void
    {
        $user = Auth::user();

        // Unit head: lock to assigned unit (fail closed when unassigned)
        if ($user->hasRole('kepala_unit')) {
            abort_unless($user->business_unit_id, 403, 'Akses ditolak.');
            $this->unit_id = $user->business_unit_id;
        }

        // Default all modes to current period
        $now = Carbon::now();
        $this->transactionDate = $now->format('Y-m-d');
        $this->week = $now->copy()->startOfWeek()->format('Y-m-d');
        $this->month = $now->format('Y-m');
        $this->semesterYear = (string) SafeDates::year($now->format('Y'));
        $this->semester = SafeDates::canOpenSemester2() ? '2' : '1';
        $this->year = (string) SafeDates::year($now->format('Y'));
    }

    /**
     * Clamp each period filter on the way in so a crafted payload can never
     * report on a day/week/month/semester/year that has not happened yet.
     */
    public function updatedTransactionDate(): void
    {
        $this->transactionDate = SafeDates::day($this->transactionDate)->format('Y-m-d');
    }

    public function updatedWeek(): void
    {
        $this->week = SafeDates::week($this->week)->format('Y-m-d');
    }

    public function updatedMonth(): void
    {
        $this->month = SafeDates::month($this->month)->format('Y-m');
    }

    public function updatedSemesterYear(): void
    {
        $this->semesterYear = (string) SafeDates::year($this->semesterYear);
        $this->semester = SafeDates::semester($this->semester, $this->semesterYear);
    }

    public function updatedSemester(): void
    {
        $this->semester = SafeDates::semester($this->semester, $this->semesterYear);
    }

    public function updatedYear(): void
    {
        $this->year = (string) SafeDates::year($this->year);
    }

    /**
     * Check if currently selected unit is TPS (weekly input frequency).
     */
    private function isWeeklyUnit(?BusinessUnit $unit): bool
    {
        return $unit && $unit->input_frequency === 'weekly';
    }

    /**
     * Return [start, end] Carbon range based on mode and active period values.
     * Returns null for weekly TPS units under daily mode (not applicable).
     */
    private function periodRange(?BusinessUnit $unit): ?array
    {
        $isWeekly = $this->isWeeklyUnit($unit);

        switch ($this->mode) {
            case 'daily':
                // Daily mode does not apply to weekly units (TPS)
                if ($isWeekly) {
                    return null;
                }
                $date = SafeDates::day($this->transactionDate);

                return [$date->copy()->startOfDay(), $date->copy()->endOfDay()];

            case 'weekly':
                // For TPS: match exact single record with transaction_date = startOfWeek (ISO)
                // For daily units: WHERE transaction_date BETWEEN startOfWeek AND endOfWeek
                $weekStart = SafeDates::week($this->week);
                $weekEnd = $weekStart->copy()->endOfWeek()->min(Carbon::today()->endOfDay());

                return [$weekStart, $weekEnd];

            case 'monthly':
                $date = SafeDates::month($this->month);

                return [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()->min(Carbon::today()->endOfDay())];

            case 'semester':
                return SafeDates::semesterRange($this->semester, $this->semesterYear);

            case 'yearly':
                return SafeDates::yearRange($this->year);

            default:
                return null;
        }
    }

    /**
     * Build DailyTransaction query based on mode, range, and unit.
     * TPS (weekly): query based on exact date (transaction_date = start of week).
     * Daily units: query based on date range.
     */
    private function buildDailyTransactionQuery(?BusinessUnit $unit, ?array $range)
    {
        if ($range === null) {
            // No relevant data (e.g. daily mode for weekly units)
            return DailyTransaction::query()->whereRaw('1 = 0');
        }

        [$start, $end] = $range;
        $q = DailyTransaction::query();

        // Unit filter
        if ($this->unit_id) {
            $q->where('business_unit_id', $this->unit_id);
        }

        // TPS (weekly): find exact record whose period matches current week
        // Column transaction_date = week start, end_date = week end
        if ($this->mode === 'weekly' && $this->isWeeklyUnit($unit) && $this->unit_id) {
            $q->where('transaction_date', $start->format('Y-m-d'))
                ->where('end_date', $end->format('Y-m-d'));
        } else {
            // Daily unit: WHERE transaction_date BETWEEN start AND end
            // For consolidated view, include all units including TPS by date
            $q->whereBetween('transaction_date', [$start->format('Y-m-d'), $end->format('Y-m-d')]);
        }

        return $q;
    }

    #[Computed]
    public function units(): Collection
    {
        return BusinessUnit::orderBy('name')->get();
    }

    #[Computed]
    public function selectedUnit(): ?BusinessUnit
    {
        return $this->unit_id ? BusinessUnit::find($this->unit_id) : null;
    }

    /**
     * Is daily mode active while selected unit is weekly?
     * Used to hide/disable daily mode picker in weekly views.
     */
    #[Computed]
    public function isDailyDisabled(): bool
    {
        // Daily mode is disabled/hidden when selected unit is weekly (TPS)
        return $this->isWeeklyUnit($this->selectedUnit);
    }

    #[Computed]
    public function availableWeeks(): Collection
    {
        $unit = $this->selectedUnit;
        if (! $this->isWeeklyUnit($unit)) {
            return collect();
        }

        return DailyTransaction::where('business_unit_id', $this->unit_id)
            ->select('transaction_date', 'end_date')
            ->distinct()
            ->orderBy('transaction_date', 'desc')
            ->get();
    }

    #[Computed]
    public function isKepalaUnit(): bool
    {
        return Auth::user()->hasRole('kepala_unit');
    }

    #[Computed]
    public function periodLabel(): string
    {
        $unit = $this->selectedUnit;

        switch ($this->mode) {
            case 'daily':
                $date = SafeDates::day($this->transactionDate);

                return $date->translatedFormat('d F Y');

            case 'weekly':
                $weekStart = SafeDates::week($this->week);
                $weekEnd = $weekStart->copy()->endOfWeek()->min(Carbon::today()->endOfDay());

                return $this->formatWeeklyRange($weekStart, $weekEnd);

            case 'monthly':
                $date = SafeDates::month($this->month);

                return $date->translatedFormat('F Y');

            case 'semester':
                $year = SafeDates::year($this->semesterYear);

                return 'Semester '.SafeDates::semester($this->semester, $this->semesterYear).' Tahun '.$year;

            case 'yearly':
                return 'Tahun '.SafeDates::year($this->year);

            default:
                return '-';
        }
    }

    private function formatWeeklyRange(Carbon $start, Carbon $end): string
    {
        if ($start->isSameMonth($end) && $start->isSameYear($end)) {
            return $start->format('j').' - '.$end->translatedFormat('j F Y');
        }

        if ($start->isSameYear($end)) {
            return $start->translatedFormat('j F').' - '.$end->translatedFormat('j F Y');
        }

        return $start->translatedFormat('j F Y').' - '.$end->translatedFormat('j F Y');
    }

    #[Computed]
    public function reportData(): array
    {
        // Fresh lookup – do not rely on cached $this->selectedUnit
        $unit = $this->unit_id ? BusinessUnit::find($this->unit_id) : null;
        $range = $this->periodRange($unit);

        $unitName = $unit ? $unit->name : 'Semua Unit (Konsolidasi)';

        // Return empty if daily mode is selected for weekly unit (TPS)
        if ($range === null) {
            return [
                'unit' => $unitName,
                'categoryRows' => collect([]),
                'totalRevenue' => 0,
                'isEmpty' => true,
                'emptyMessage' => 'Mode Harian tidak tersedia untuk unit TPS karena data diinput per minggu. Silakan pilih mode Mingguan atau Bulanan.',
            ];
        }

        // Fetch matching DailyTransaction IDs
        $transactionIds = $this->buildDailyTransactionQuery($unit, $range)->pluck('id');

        if ($transactionIds->isEmpty()) {
            return [
                'unit' => $unitName,
                'categoryRows' => collect([]),
                'totalRevenue' => 0,
                'isEmpty' => true,
                'emptyMessage' => 'Tidak ada data pemasukan pada periode ini.',
            ];
        }

        // Aggregate details per category  -  single query
        $aggregatedRows = TransactionItem::whereIn('daily_transaction_id', $transactionIds)
            ->select(
                'transaction_category_id',
                DB::raw('SUM(quantity) as totalQuantity'),
                DB::raw('MAX(unit_price) as unit_price'),   // unit price is constant over the period (MAX is enough)
                DB::raw('SUM(subtotal) as totalSubtotal')
            )
            ->groupBy('transaction_category_id')
            ->with('transactionCategory.businessUnit')
            ->get();

        // Shape categoryRows into the expected format
        $categoryRows = $aggregatedRows->map(function ($row) {
            $category = $row->transactionCategory;

            return [
                'categoryId' => $category->id,
                'category' => $category->name,
                'unitName' => $category->businessUnit->name,
                'type' => $category->type->value,
                'unit_price' => $category->type->usesQuantity() ? (float) $row->unit_price : null,
                'totalQuantity' => $category->type->usesQuantity() ? (int) $row->totalQuantity : null,
                'subtotal' => (float) $row->totalSubtotal,
            ];
        })->sortBy('category')->values();

        $totalRevenue = $categoryRows->sum('subtotal');

        return [
            'unit' => $unitName,
            'categoryRows' => $categoryRows,
            'totalRevenue' => $totalRevenue,
            'isEmpty' => $categoryRows->isEmpty(),
            'emptyMessage' => 'Tidak ada data pemasukan pada periode ini.',
        ];
    }

    public function updatedMode(): void
    {
        // When the daily mode is picked for a weekly unit, switch to weekly automatically
        $unit = $this->selectedUnit;
        if ($this->mode === 'daily' && $this->isWeeklyUnit($unit)) {
            $this->mode = 'weekly';
        }
    }

    public function updatingUnitId($value): void
    {
        $user = Auth::user();
        if ($user && $user->hasRole('kepala_unit') && (! $user->business_unit_id || (int) $value !== (int) $user->business_unit_id)) {
            abort(403, 'Unauthorized');
        }
    }

    public function updatedUnitId(): void
    {
        // When switching to TPS while still in daily mode → move to weekly automatically
        $unit = BusinessUnit::find($this->unit_id);
        if ($this->mode === 'daily' && $this->isWeeklyUnit($unit)) {
            $this->mode = 'weekly';
        }
    }

    public function render()
    {
        $user = Auth::user();
        if ($user && $user->hasRole('kepala_unit')) {
            abort_unless($user->business_unit_id, 403, 'Akses ditolak.');
            if ($this->unit_id !== $user->business_unit_id) {
                $this->unit_id = $user->business_unit_id;
            }
        }

        return view('livewire.revenue.revenue');
    }
}
