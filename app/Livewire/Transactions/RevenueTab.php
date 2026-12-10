<?php

namespace App\Livewire\Transactions;

use App\Models\BusinessUnit;
use App\Models\DailyTransaction;
use App\Models\JournalEntry;
use App\Models\TransactionItem;
use App\Support\BumdesCashBalance;
use App\Support\SafeDates;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class RevenueTab extends Component
{
    #[Reactive]
    public $unitId = null;

    #[Reactive]
    public string $mode = 'daily';

    #[Reactive]
    public string $transactionDate = '';

    #[Reactive]
    public string $week = '';

    #[Reactive]
    public string $month = '';

    #[Reactive]
    public string $semester = '1';

    #[Reactive]
    public string $semesterYear = '';

    #[Reactive]
    public string $year = '';

    private function isWeeklyUnit(?BusinessUnit $unit): bool
    {
        return $unit && $unit->input_frequency === 'weekly';
    }

    private function periodRange(?BusinessUnit $unit): ?array
    {
        $isWeekly = $this->isWeeklyUnit($unit);

        switch ($this->resolvedMode()) {
            case 'daily':
                $date = SafeDates::day($this->transactionDate);

                return [$date->copy()->startOfDay(), $date->copy()->endOfDay()];

            case 'weekly':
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

    private function buildDailyTransactionQuery(?BusinessUnit $unit, ?array $range)
    {
        if ($range === null) {
            return DailyTransaction::query()->whereRaw('1 = 0');
        }

        [$start, $end] = $range;
        $q = DailyTransaction::query();

        $unitId = $this->resolvedUnitId();

        if ($unitId && is_numeric($unitId)) {
            $q->where('business_unit_id', (int) $unitId);
        }

        $q->whereBetween('transaction_date', [$start->format('Y-m-d'), $end->format('Y-m-d')]);

        return $q;
    }

    #[Computed]
    public function selectedUnit(): ?BusinessUnit
    {
        $unitId = $this->resolvedUnitId();

        return ($unitId && is_numeric($unitId)) ? BusinessUnit::find($unitId) : null;
    }

    #[Computed]
    public function isKepalaUnit(): bool
    {
        return Auth::user()->hasRole('kepala_unit');
    }

    public function isBumdesScope(): bool
    {
        $unitId = $this->resolvedUnitId();

        return ! Auth::user()?->hasRole('kepala_unit') && ($unitId === 'bumdes' || empty($unitId));
    }

    #[Computed]
    public function periodLabel(): string
    {
        switch ($this->resolvedMode()) {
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

    /**
     * Income/expense/net totals read from the same source as Laba Rugi:
     * journal entries grouped by COA account type over the same period and
     * unit scope. Per-category rows below still come from transaction items
     * (they have no journal equivalent), but the headline figures always
     * match the profit/loss report.
     *
     * BUMDes scope: revenue = prior cash balance + per-unit net income;
     * expenses = total KBM entries.
     *
     * @return array{0: float, 1: float}
     */
    private function journalTotals(array $range): array
    {
        [$start, $end] = $range;

        if ($this->isBumdesScope()) {
            $directRevenue = (float) JournalEntry::where('voucher_number', 'like', 'DBM%')
                ->whereNull('business_unit_id')
                ->whereNull('daily_transaction_id')
                ->whereDate('transaction_date', '>=', $start->format('Y-m-d'))
                ->whereDate('transaction_date', '<=', $end->format('Y-m-d'))
                ->whereHas('account', fn ($q) => $q->whereIn('type', ['pendapatan', 'pendapatan_lain']))
                ->sum(DB::raw('credit - debit'));

            // Daily mode shows only what came in that day; the cumulative
            // opening balance belongs to monthly/periodic reports, not daily.
            $opening = $this->resolvedMode() === 'daily' ? 0.0 : BumdesCashBalance::getOpeningBalance($start);
            $revenue = $opening + BumdesCashBalance::getTotalNetUnitIncome($start, $end) + $directRevenue;

            $expenses = (float) JournalEntry::where('voucher_number', 'like', 'KBM%')
                ->whereDate('transaction_date', '>=', $start->format('Y-m-d'))
                ->whereDate('transaction_date', '<=', $end->format('Y-m-d'))
                ->whereHas('account', fn ($q) => $q->whereIn('type', ['hpp', 'beban', 'beban_lain']))
                ->sum(DB::raw('debit - credit'));

            return [$revenue, $expenses];
        }

        $sums = JournalEntry::query()
            ->join('accounts', 'accounts.id', '=', 'journal_entries.account_id')
            ->whereIn('accounts.type', ['pendapatan', 'pendapatan_lain', 'hpp', 'beban', 'beban_lain'])
            ->whereBetween('journal_entries.transaction_date', [$start->format('Y-m-d'), $end->format('Y-m-d')]);

        $unitId = $this->resolvedUnitId();

        if ($unitId === 'all') {
            $sums->whereNotNull('journal_entries.business_unit_id');
        } elseif ($unitId && is_numeric($unitId)) {
            $sums->where('journal_entries.business_unit_id', (int) $unitId);
        }

        $sums = $sums->selectRaw('accounts.type as type, SUM(journal_entries.debit) as d, SUM(journal_entries.credit) as c')
            ->groupBy('accounts.type')
            ->get();

        $netOf = fn (string $type, string $direction): float => (float) $sums
            ->where('type', $type)
            ->sum(fn ($row) => $direction === 'credit' ? $row->c - $row->d : $row->d - $row->c);

        $revenue = $netOf('pendapatan', 'credit') + $netOf('pendapatan_lain', 'credit');
        $expenses = $netOf('hpp', 'debit') + $netOf('beban', 'debit') + $netOf('beban_lain', 'debit');

        return [$revenue, $expenses];
    }

    #[Computed]
    public function reportData(): array
    {
        $unitId = $this->resolvedUnitId();
        $unit = ($unitId && is_numeric($unitId)) ? BusinessUnit::find($unitId) : null;
        $range = $this->periodRange($unit);
        $unitName = $unit ? $unit->name : ($unitId === 'bumdes' ? 'BUMDes' : 'Semua Unit Usaha');

        if ($range === null) {
            return [
                'unit' => $unitName,
                'categoryRows' => collect([]),
                'totalRevenue' => 0,
                'unitTotalExpense' => 0,
                'netIncome' => 0,
                'isEmpty' => true,
                'emptyMessage' => 'Mode Harian tidak tersedia untuk unit TPS karena data diinput per minggu. Silakan pilih mode Mingguan atau Bulanan.',
            ];
        }

        // BUMDes scope: headline from virtual entries + KBM, no category rows
        if ($this->isBumdesScope()) {
            [$journalRevenue, $journalExpenses] = $this->journalTotals($range);

            return [
                'unit' => $unitName,
                'categoryRows' => collect([]),
                'totalRevenue' => $journalRevenue,
                'unitTotalExpense' => $journalExpenses,
                'netIncome' => $journalRevenue - $journalExpenses,
                'isEmpty' => false,
                'emptyMessage' => '',
            ];
        }

        $transactionQuery = $this->buildDailyTransactionQuery($unit, $range);
        $transactionIds = $transactionQuery->pluck('id');

        if ($transactionIds->isEmpty()) {
            return [
                'unit' => $unitName,
                'categoryRows' => collect([]),
                'totalRevenue' => 0,
                'unitTotalExpense' => 0,
                'netIncome' => 0,
                'isEmpty' => true,
                'emptyMessage' => 'Tidak ada data pemasukan pada periode ini.',
            ];
        }

        $aggregatedRows = TransactionItem::whereIn('daily_transaction_id', $transactionIds)
            ->select(
                'transaction_category_id',
                DB::raw('SUM(quantity) as totalQuantity'),
                DB::raw('MAX(unit_price) as unit_price'),
                DB::raw('SUM(subtotal) as totalSubtotal'),
                DB::raw('MIN(daily_transaction_id) as daily_transaction_id')
            )
            ->groupBy('transaction_category_id')
            ->with('transactionCategory.businessUnit')
            ->get();

        $categoryRows = $aggregatedRows->map(function ($row) {
            $category = $row->transactionCategory;

            return [
                'categoryId' => $category->id,
                'category' => $category->name,
                'unitName' => $category->businessUnit?->name ?? '-',
                'type' => $category->type->value,
                'unit_price' => $category->type->usesQuantity() ? (float) $row->unit_price : null,
                'totalQuantity' => $category->type->usesQuantity() ? (int) $row->totalQuantity : null,
                'subtotal' => (float) $row->totalSubtotal,
                'daily_transaction_id' => (int) $row->daily_transaction_id,
            ];
        })->sortBy('category')->values();

        $totalRevenue = $categoryRows->sum('subtotal');
        $dailyTransactionId = $this->resolvedMode() === 'daily' ? $categoryRows->first()['daily_transaction_id'] ?? null : null;

        // Headline figures from journals (same as Laba Rugi), not from items/headers.
        [$journalRevenue, $journalExpenses] = $this->journalTotals($range);

        return [
            'unit' => $unitName,
            'categoryRows' => $categoryRows,
            'totalRevenue' => $journalRevenue,
            'unitTotalExpense' => $journalExpenses,
            'netIncome' => $journalRevenue - $journalExpenses,
            'isEmpty' => $categoryRows->isEmpty(),
            'emptyMessage' => 'Tidak ada data pemasukan pada periode ini.',
            'dailyTransactionId' => $dailyTransactionId,
        ];
    }

    /**
     * Reactive props are owned by the parent and may not be written to here
     * (Livewire throws "Cannot mutate reactive prop" on dehydrate). Anything
     * that needs a normalized value reads through these resolvers instead.
     *
     * @var list<string>
     */
    private const MODES = ['daily', 'weekly', 'monthly', 'semester', 'yearly'];

    /**
     * The active period mode, falling back to 'daily' when the parent passes
     * something that is not a known mode.
     */
    private function resolvedMode(): string
    {
        return in_array($this->mode, self::MODES, true) ? $this->mode : 'daily';
    }

    /**
     * The unit scope the viewer may actually see: a unit head is always pinned
     * to their own unit, whatever the parent passed in.
     */
    private function resolvedUnitId(): mixed
    {
        $user = Auth::user();

        if ($user && $user->hasRole('kepala_unit')) {
            abort_unless($user->business_unit_id, 403, 'Akses ditolak.');

            return $user->business_unit_id;
        }

        return $this->unitId;
    }

    public function render()
    {
        // The view reads the resolved values, not the raw reactive props, so a
        // stray value from the parent cannot leak into what is displayed.
        return view('livewire.transactions.revenue-tab', [
            'mode' => $this->resolvedMode(),
            'unitId' => $this->resolvedUnitId(),
        ]);
    }
}
