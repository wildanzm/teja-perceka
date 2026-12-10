<?php

namespace App\Livewire\Transactions;

use App\Models\BusinessUnit;
use App\Support\SafeDates;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class HistoryRecap extends Component
{
    /** Which page this component renders: the 'revenue' recap or the 'journal' ledger. */
    public string $view = 'revenue';

    /**
     * Every period mode the filter card offers. The mode is URL-writable, so
     * anything else is collapsed to 'daily' instead of being passed down to
     * the child tabs, which can only read their reactive props.
     *
     * @var list<string>
     */
    private const MODES = ['daily', 'weekly', 'monthly', 'semester', 'yearly'];

    public mixed $unit_id = null;

    #[Url(as: 'periode')]
    public string $mode = 'daily';

    #[Url]
    public string $transactionDate = '';

    #[Url]
    public string $week = '';

    #[Url]
    public string $month = '';

    #[Url]
    public string $semester = '1';

    #[Url]
    public string $semesterYear = '';

    #[Url]
    public string $year = '';

    public string $sortField = 'transaction_date';

    public string $sortDirection = 'asc';

    public string $sortOption = 'transaction_date-asc';

    /** Journal tab view: 'summary' (aggregated) or 'detailed' (per voucher). */
    public string $viewMode = 'detailed';

    /** Journal tab free-text filter. */
    public string $search = '';

    public function updatedSortOption(): void
    {
        [$field, $direction] = array_pad(explode('-', $this->sortOption, 2), 2, 'asc');

        if (! in_array($field, ['transaction_date', 'voucher_number'])) {
            $field = 'transaction_date';
        }

        $this->sortField = $field;
        $this->sortDirection = $direction === 'desc' ? 'desc' : 'asc';
        $this->sortOption = $field.'-'.$this->sortDirection;
    }

    public function sortJournalsBy(string $field): void
    {
        if (! in_array($field, ['transaction_date', 'voucher_number'])) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->sortOption = $this->sortField.'-'.$this->sortDirection;
    }

    public function mount(): void
    {
        $this->view = request()->routeIs('journal.index') ? 'journal' : 'revenue';

        // Clamp a mode that arrived through the URL (?periode=...) before it is
        // handed to the child tabs as a read-only reactive prop.
        $this->mode = in_array($this->mode, self::MODES, true) ? $this->mode : 'daily';

        $user = Auth::user();

        if ($user->hasRole('kepala_unit')) {
            abort_unless($user->business_unit_id, 403, 'Akses ditolak.');
            $this->unit_id = $user->business_unit_id;
        } elseif (empty($this->unit_id)) {
            $this->unit_id = 'bumdes';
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
     * The period filters are client-writable, so each one is clamped on the way
     * in: a hand-crafted payload can never list a day/week/month/semester/year
     * that has not happened yet.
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

    #[Computed]
    public function units(): Collection
    {
        return BusinessUnit::orderBy('name')->get();
    }

    #[Computed]
    public function selectedUnit(): ?BusinessUnit
    {
        return ($this->unit_id && is_numeric($this->unit_id)) ? BusinessUnit::find($this->unit_id) : null;
    }

    public function updatedMode(): void
    {
        // The mode is URL-writable (?periode=...), so an unknown value is
        // collapsed back to a real one. The child tabs receive it as a
        // read-only reactive prop and cannot repair it themselves.
        $this->mode = in_array($this->mode, self::MODES, true) ? $this->mode : 'daily';
    }

    public function updatingUnitId(mixed $value): void
    {
        $user = Auth::user();

        if ($user?->hasRole('kepala_unit') && $value !== $user->business_unit_id) {
            abort(403, 'Unauthorized');
        }
    }

    public function render(): View
    {
        // Security fallback: a unit head can only ever read their own unit.
        $user = Auth::user();

        if ($user?->hasRole('kepala_unit')) {
            abort_unless($user->business_unit_id, 403, 'Akses ditolak.');
            $this->unit_id = $user->business_unit_id;
        }

        return view('livewire.transactions.history-recap')
            ->title($this->view === 'journal' ? 'Jurnal Umum' : 'Rekap Transaksi');
    }
}
