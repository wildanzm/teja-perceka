<?php

namespace App\Livewire\Reports;

use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\JournalEntry;
use App\Support\BumdesCashBalance;
use App\Support\PdfExport;
use App\Support\SafeDates;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read string $movementLabel
 * @property-read string $periodLabel
 */
#[Layout('layouts.app')]
#[Title('Laporan Buku Besar')]
class GeneralLedger extends Component
{
    /** null = consolidate all units */
    public mixed $unit_id = null;

    /** Format Y-m (monthly), Y (yearly), or the semester year (semester) */
    public string $period = '';

    /** 'monthly' | 'semester' | 'yearly' */
    public string $mode = 'monthly';

    /** '1' | '2', read only when mode is 'semester' */
    public string $semester = '1';

    /** Format Y, read only when mode is 'semester' */
    public string $semesterYear = '';

    public ?int $account_id = null;

    public function mount(): void
    {
        $user = Auth::user();

        // A unit head is pinned to their own unit.
        if ($user->hasRole('kepala_unit')) {
            $this->unit_id = $user->business_unit_id;
        } elseif (empty($this->unit_id)) {
            $this->unit_id = 'bumdes';
        }

        $this->period = Carbon::now()->format('Y-m');
        $this->semesterYear = (string) SafeDates::year($this->semesterYear ?: Carbon::now()->format('Y'));
        $this->semester = SafeDates::canOpenSemester2() ? '2' : '1';

        $firstAccount = Account::where('type', '!=', 'header')->orderBy('code')->first();
        if ($firstAccount) {
            $this->account_id = $firstAccount->id;
        }
    }

    private function getNormalBalanceType(string $type): string
    {
        $type = strtolower($type);
        if (in_array($type, ['aktiva', 'aset', 'beban', 'beban_lain', 'hpp'])) {
            return 'debit';
        }

        return 'credit';
    }

    public function isBumdesScope(): bool
    {
        return ! Auth::user()?->hasRole('kepala_unit') && ($this->unit_id === 'bumdes' || empty($this->unit_id));
    }

    /**
     * Resolve the selected period to a start/end date pair.
     *
     * Every branch is clamped through SafeDates, so a crafted payload can never
     * describe a month, semester, or year that has not happened yet.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function periodRange(): array
    {
        return match ($this->mode) {
            'yearly' => SafeDates::yearRange($this->period),
            'semester' => SafeDates::semesterRange($this->semester, $this->semesterYear),
            default => SafeDates::monthRange($this->period),
        };
    }

    /**
     * Human label for the active period, used in the PDF header and filename.
     */
    #[Computed]
    public function periodLabel(): string
    {
        return match ($this->mode) {
            'yearly' => 'Tahun '.SafeDates::year($this->period),
            'semester' => 'Semester '.SafeDates::semester($this->semester, $this->semesterYear)
                .' '.SafeDates::year($this->semesterYear),
            default => SafeDates::month($this->period)->translatedFormat('F Y'),
        };
    }

    /**
     * Subtotal row label in the ledger table, so the sum names its own window.
     */
    #[Computed]
    public function movementLabel(): string
    {
        return match ($this->mode) {
            'yearly' => 'MUTASI TAHUN INI',
            'semester' => 'MUTASI SEMESTER INI',
            default => 'MUTASI BULAN INI',
        };
    }

    public function updatedMode(): void
    {
        $now = Carbon::now();

        if ($this->mode === 'yearly') {
            $this->period = (string) SafeDates::year($now->format('Y'));
        } elseif ($this->mode === 'semester') {
            $this->semesterYear = (string) SafeDates::year($now->format('Y'));
            $this->semester = SafeDates::canOpenSemester2() ? '2' : '1';
        } else {
            $this->period = $now->format('Y-m');
        }
    }

    /**
     * Clamp the client-writable period once Livewire has assigned it: a crafted
     * payload must never describe a month/semester/year that has not happened yet.
     *
     * Livewire gives the "updating" hook no way to replace the incoming value, so
     * the clamp runs after assignment and writes the corrected value back.
     */
    public function updatedPeriod(): void
    {
        $this->period = $this->mode === 'yearly'
            ? (string) SafeDates::year($this->period)
            : SafeDates::month($this->period)->format('Y-m');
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

    #[Computed]
    public function units(): Collection
    {
        return BusinessUnit::orderBy('name')->get();
    }

    #[Computed]
    public function accounts(): Collection
    {
        return Account::where('type', '!=', 'header')->orderBy('code')->get();
    }

    #[Computed]
    public function isKepalaUnit(): bool
    {
        return Auth::user()->hasRole('kepala_unit');
    }

    #[Computed]
    public function canPrint(): bool
    {
        return Auth::user()->hasAnyRole(['kepala_unit', 'sekretaris', 'bendahara', 'direktur_bumdes']);
    }

    /**
     * Kepala desa and pengawas see the figures only, with no signature block.
     */
    #[Computed]
    public function showSignature(): bool
    {
        return ! Auth::user()->hasAnyRole(['kepala_desa', 'pengawas']);
    }

    #[Computed]
    public function selectedUnit(): ?BusinessUnit
    {
        return ($this->unit_id && is_numeric($this->unit_id)) ? BusinessUnit::find($this->unit_id) : null;
    }

    #[Computed]
    public function reportData(): array
    {
        $transactions = collect();
        $openingBalance = 0;
        $selectedAccount = null;
        $normalBalance = 'debit';
        $totalDebit = 0;
        $totalCredit = 0;

        if ($this->account_id && $this->period) {
            $selectedAccount = Account::find($this->account_id);

            if ($selectedAccount) {
                $normalBalance = $this->getNormalBalanceType($selectedAccount->type);
                [$startDate, $endDate] = $this->periodRange();

                // Only the BUMDes ledger carries a prior-period balance: unit
                // ledgers restart at zero each month, and BUMDes cash is
                // already summarized by the virtual "Saldo Kas" row (DBM001),
                // so adding it here too would count it twice.
                $carriesOpening = $this->isBumdesScope()
                    && ! in_array($selectedAccount->code, ['1-1100', '1-1200'], true);

                if ($carriesOpening) {
                    $openingQuery = JournalEntry::where('account_id', $this->account_id)
                        ->whereDate('transaction_date', '<', $startDate->format('Y-m-d'))
                        ->where(function ($q) {
                            $q->where('voucher_number', 'like', 'KBM%')
                                ->orWhere(function ($sub) {
                                    $sub->where('voucher_number', 'like', 'DBM%')
                                        ->whereNull('daily_transaction_id')
                                        ->whereNull('business_unit_id');
                                });
                        });

                    $openingDebit = (clone $openingQuery)->sum('debit');
                    $openingCredit = (clone $openingQuery)->sum('credit');

                    $openingBalance = $normalBalance === 'debit'
                        ? $openingDebit - $openingCredit
                        : $openingCredit - $openingDebit;
                }

                // Get current transactions
                $currentQuery = JournalEntry::with('businessUnit')
                    ->where('account_id', $this->account_id)
                    ->whereBetween('transaction_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                    ->orderBy('transaction_date', 'asc')
                    ->orderBy('id', 'asc');

                if ($this->isBumdesScope()) {
                    $currentQuery->where(function ($q) {
                        $q->where('voucher_number', 'like', 'KBM%')
                            ->orWhere(function ($sub) {
                                $sub->where('voucher_number', 'like', 'DBM%')
                                    ->whereNull('daily_transaction_id')
                                    ->whereNull('business_unit_id');
                            });
                    });
                } elseif ($this->unit_id === 'all') {
                    // "Semua Unit Usaha": every unit journal. BUMDes-only vouchers carry no
                    // business_unit_id, so they are excluded here on purpose.
                    $currentQuery->whereNotNull('business_unit_id');
                } elseif ($this->unit_id && is_numeric($this->unit_id)) {
                    $currentQuery->where('business_unit_id', (int) $this->unit_id);
                } else {
                    // Fail closed. isBumdesScope() conjoins a role test with a unit-value
                    // test, so a kepala_unit whose unit is missing reaches neither branch;
                    // falling through would silently return every unit's rows.
                    abort(403, 'Unit scope tidak dapat ditentukan untuk laporan ini.');
                }

                $transactions = $currentQuery->get();
                $totalDebit = $transactions->sum('debit');
                $totalCredit = $transactions->sum('credit');

                // BUMDes scope: virtual entries (prior cash balance + per-unit net income) are
                // injected into the transaction list for cash (1-1100), equity (3-2000) and
                // revenue (4-2000) accounts.
                if ($this->isBumdesScope() && in_array($selectedAccount->code, ['1-1100', '1-1200', '3-2000', '4-2000'])) {
                    $isCash = in_array($selectedAccount->code, ['1-1100', '1-1200']);
                    $virtualEntries = BumdesCashBalance::getBumdesVirtualEntries($startDate, $endDate, $this->mode);
                    $relevantVirtuals = $virtualEntries->filter(fn ($entry) => $entry->account_id === $selectedAccount->id);

                    if ($relevantVirtuals->isNotEmpty()) {
                        $transactions = $transactions->concat($relevantVirtuals);
                        $totalDebit += $relevantVirtuals->sum('debit');
                        $totalCredit += $relevantVirtuals->sum('credit');
                    }
                }

                if ($this->isBumdesScope()) {
                    $transactions = BumdesCashBalance::sequenceDbmVouchers($transactions)->sortBy([
                        fn ($a, $b) => $a->transaction_date <=> $b->transaction_date,
                        fn ($a, $b) => $a->voucher_number <=> $b->voucher_number,
                        fn ($a, $b) => $a->id <=> $b->id,
                    ])->values();
                }
            }
        }

        return compact('transactions', 'openingBalance', 'selectedAccount', 'normalBalance', 'totalDebit', 'totalCredit');
    }

    // Preview PDF (inline, via ReportPreviewController)

    /**
     * Build the ledger PDF for inline preview.
     *
     * @return array{0: \Barryvdh\DomPDF\PDF, 1: string}
     */
    public function buildReportPdf(): array
    {
        // Re-pin the unit head exactly as render() does, so the export path does not
        // depend on the caller (ReportPreviewController) having scoped correctly.
        $user = Auth::user();
        if ($user && $user->hasRole('kepala_unit')) {
            $this->unit_id = $user->business_unit_id;
        }

        $data = $this->reportData;
        if (! $data['selectedAccount']) {
            abort(404, 'Kode Akun tidak ditemukan.');
        }

        $unit = $this->selectedUnit;
        $entityName = $unit ? strtoupper($unit->name) : 'BUMDESA TEJA PERCEKA';

        [$start, $end] = $this->periodRange();
        $printDate = strtoupper($end->translatedFormat('d F Y'));
        $signatureDate = PdfExport::signatureDate($end);
        $periodLabel = $this->periodLabel;
        $movementLabel = $this->movementLabel;

        $signatory = Auth::user()->name;
        $position = match (true) {
            Auth::user()->hasRole('direktur_bumdes') => 'Direktur',
            Auth::user()->hasRole('sekretaris') => 'Sekretaris',
            Auth::user()->hasRole('bendahara') => 'Bendahara',
            Auth::user()->hasRole('kepala_unit') => 'Kepala Unit'.($unit ? ' '.$unit->name : ''),
            default => '',
        };

        set_time_limit(120);

        $pdf = Pdf::loadView('pdf.general-ledger', array_merge($data, compact('periodLabel', 'movementLabel', 'entityName', 'printDate', 'signatureDate', 'signatory', 'position'), ['showSignature' => $this->showSignature]))
            ->setPaper('a4', 'portrait');

        $unitLabel = $unit ? $unit->name : ($this->isBumdesScope() ? 'BUMDes' : 'Semua Unit');

        return [$pdf, PdfExport::filename('Buku Besar', $unitLabel, $data['selectedAccount']->code.' '.$data['selectedAccount']->name, $periodLabel)];
    }

    public function updatingUnitId($value): void
    {
        $user = Auth::user();
        if ($user && $user->hasRole('kepala_unit') && (int) $value !== (int) $user->business_unit_id) {
            abort(403, 'Unauthorized');
        }
    }

    public function render()
    {
        $user = Auth::user();
        // Pin a unit head to their own unit on every render. Compared as strings because
        // wire:model submits unit_id as a string while the column is an int, so a strict
        // !== between the two would re-assign on every request.
        if ($user && $user->hasRole('kepala_unit') && (string) $this->unit_id !== (string) $user->business_unit_id) {
            $this->unit_id = $user->business_unit_id;
        }

        $unit = $this->selectedUnit;

        return view('livewire.reports.general-ledger', [
            'entityName' => $unit ? strtoupper($unit->name) : 'BUMDESA TEJA PERCEKA',
        ]);
    }
}
