<?php

namespace App\Http\Controllers;

use App\Livewire\ProfitLoss\ProfitAllocation;
use App\Livewire\ProfitLoss\ProfitLoss;
use App\Livewire\Reports\GeneralLedger;
use App\Livewire\Reports\TrialBalance;
use App\Livewire\Transactions\Journal;
use App\Support\SafeDates;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ReportPreviewController extends Controller
{
    /**
     * Stream the report PDF inline so the browser opens it in a new tab
     * where the user can print directly (Ctrl+P) without downloading first.
     */
    public function __invoke(Request $request, string $report): Response
    {
        // Blade emits empty filter values as `''`; treat them as absent
        // so `nullable` + format rules pass.
        $request->merge(collect($request->only([
            'unit', 'mode', 'period', 'semester', 'semester_year',
            'account', 'date', 'week', 'month', 'year', 'view', 'sort', 'dir',
        ]))->map(fn ($value) => $value === '' ? null : $value)->all());

        $validated = $request->validate([
            'unit' => ['nullable', 'string', 'max:50'],
            'mode' => ['nullable', 'in:daily,weekly,monthly,semester,yearly'],
            'period' => ['nullable', 'string', 'max:7'],
            'semester' => ['nullable', 'in:1,2'],
            'semester_year' => ['nullable', 'integer', 'min:2020', 'max:'.Carbon::now()->year],
            'account' => ['nullable', 'integer', 'exists:accounts,id'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'week' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'month' => ['nullable', 'date_format:Y-m', 'before_or_equal:'.Carbon::now()->format('Y-m')],
            'year' => ['nullable', 'integer', 'min:2020', 'max:'.Carbon::now()->year],
            'sort' => ['nullable', 'in:transaction_date,voucher_number'],
            'dir' => ['nullable', 'in:asc,desc'],
            'view' => ['nullable', 'in:summary,detailed'],
        ]);

        // Fail closed on unknown unit scopes: builders only understand
        // bumdes/all/numeric, anything else would aggregate unfiltered.
        $unit = $validated['unit'] ?? null;
        if ($unit !== null && $unit !== 'bumdes' && $unit !== 'all' && ! is_numeric($unit)) {
            abort(422, 'Unit tidak dikenal.');
        }

        $user = Auth::user();
        abort_unless($user !== null, 403);

        if ($report === 'jurnal-umum') {
            return $this->journalPreview($validated, $user);
        }

        $tab = match ($report) {
            'laba-rugi' => $this->profitLoss($validated, $user),
            'alokasi-laba' => $this->profitAllocation($validated, $user),
            'buku-besar' => $this->generalLedger($validated, $user),
            'neraca-saldo' => $this->trialBalance($validated, $user),
            default => abort(404),
        };

        // Widen the execution window for large period exports.
        set_time_limit(120);

        [$pdf, $filename] = $tab->buildReportPdf();

        return $pdf->stream($filename);
    }

    private function applyPeriod(object $tab, array $validated): void
    {
        // Report periods only support monthly/semester/yearly: anything else
        // is a wrong-period request, not a monthly report.
        $mode = $validated['mode'] ?? 'monthly';
        abort_unless(in_array($mode, ['monthly', 'semester', 'yearly'], true), 422, 'Mode periode tidak didukung.');
        $tab->mode = $mode;

        // Re-clamp through SafeDates: even a value that passed validation is
        // normalised, so the export can never describe a future period.
        $tab->period = match ($mode) {
            'yearly' => (string) SafeDates::year($validated['period'] ?? null),
            default => SafeDates::month($validated['period'] ?? null)->format('Y-m'),
        };
        $tab->semesterYear = (string) SafeDates::year($validated['semester_year'] ?? null);
        $tab->semester = SafeDates::semester($validated['semester'] ?? null, $tab->semesterYear);
    }

    private function resolveUnit(array $validated, object $user): mixed
    {
        // kepala_unit is locked to their own unit, same as each render().
        // A unit head without an assigned unit cannot preview anything.
        if ($user->hasRole('kepala_unit')) {
            abort_unless($user->business_unit_id, 403);

            return $user->business_unit_id;
        }

        return $validated['unit'] ?? null;
    }

    private function ensureCanPrint(object $user): void
    {
        // Mirrors each report's canPrint: read-only roles (kepala_desa,
        // pengawas) may open the page but must not export the PDF.
        abort_unless($user->hasAnyRole(['kepala_unit', 'sekretaris', 'bendahara', 'direktur_bumdes']), 403);
    }

    private function profitLoss(array $validated, object $user): ProfitLoss
    {
        $this->ensureCanPrint($user);
        $tab = new ProfitLoss;
        $tab->unit_id = $this->resolveUnit($validated, $user);
        $this->applyPeriod($tab, $validated);

        return $tab;
    }

    private function profitAllocation(array $validated, object $user): ProfitAllocation
    {
        // Mirrors routes/web.php & ProfitAllocation::canEdit: only core BUMDes
        // management roles may print the signed profit allocation report.
        abort_unless($user->hasAnyRole(['sekretaris', 'bendahara', 'direktur_bumdes']), 403);

        $tab = new ProfitAllocation;
        $this->applyPeriod($tab, $validated);

        return $tab;
    }

    private function generalLedger(array $validated, object $user): GeneralLedger
    {
        $this->ensureCanPrint($user);
        $tab = new GeneralLedger;
        $tab->unit_id = $this->resolveUnit($validated, $user);
        $this->applyPeriod($tab, $validated);
        $tab->account_id = isset($validated['account']) ? (int) $validated['account'] : null;

        return $tab;
    }

    private function trialBalance(array $validated, object $user): TrialBalance
    {
        $this->ensureCanPrint($user);
        $tab = new TrialBalance;
        $tab->unit_id = $this->resolveUnit($validated, $user);
        $this->applyPeriod($tab, $validated);

        return $tab;
    }

    /**
     * Journal preview keeps its own validation: only reporting modes
     * (monthly/semester/yearly) are printable.
     */
    private function journalPreview(array $validated, object $user): Response
    {
        $this->ensureCanPrint($user);

        $request = request();
        $request->validate([
            'mode' => ['required', 'in:monthly,semester,yearly'],
        ]);

        $journal = new Journal;
        // Same unit lock as Journal::render(); a unit head without an
        // assigned unit gets 403 via resolveUnit instead of unscoped rows.
        $journal->unitId = $this->resolveUnit($validated, $user);
        $journal->mode = $validated['mode'];
        // Re-clamp each period input so the export cannot describe a future
        // day/week/month/semester/year even if the query string said otherwise.
        $journal->transactionDate = isset($validated['date']) ? SafeDates::day($validated['date'])->format('Y-m-d') : '';
        $journal->week = isset($validated['week']) ? SafeDates::week($validated['week'])->format('Y-m-d') : '';
        $journal->month = isset($validated['month']) ? SafeDates::month($validated['month'])->format('Y-m') : '';
        $journal->semesterYear = (string) SafeDates::year($validated['semester_year'] ?? null);
        $journal->semester = SafeDates::semester($validated['semester'] ?? null, $journal->semesterYear);
        $journal->year = (string) SafeDates::year($validated['year'] ?? null);
        $journal->sortField = $validated['sort'] ?? 'transaction_date';
        $journal->sortDirection = $validated['dir'] ?? 'asc';
        $journal->viewMode = $validated['view'] ?? 'detailed';

        // Widen the execution window for large period exports.
        set_time_limit(120);

        [$pdf, $filename] = $journal->buildReportPdf();

        return $pdf->stream($filename);
    }
}
