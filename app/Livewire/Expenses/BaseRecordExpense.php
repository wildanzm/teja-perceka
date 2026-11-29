<?php

namespace App\Livewire\Expenses;

use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\JournalEntry;
use App\Support\Rupiah;
use App\Support\SafeDates;
use App\Support\VoucherNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Shared Livewire workflow for recording, listing, editing, and deleting
 * cash-out expense vouchers with serialized, collision-free voucher numbering.
 *
 * @property-read EloquentCollection<int, JournalEntry> $history
 * @property-read float $historyTotal
 * @property-read EloquentCollection<int, Account> $expenseAccounts
 * @property-read list<array{id: string, label: string}> $expenseAccountOptions
 */
abstract class BaseRecordExpense extends Component
{
    protected const CASH_ACCOUNT_CODE = '1-1100';

    protected const HISTORY_LIMIT = 50;

    #[Locked]
    public ?int $unitId = null;

    #[Locked]
    public ?BusinessUnit $unit = null;

    public string $transactionDate = '';

    /** @var array<int, array{account_id: string|int|null, description: string|null, amount: string|float|int|null}> */
    public array $items = [];

    public float $totalExpense = 0;

    public string $filterMode = 'daily';

    public string $filterDate = '';

    public string $filterMonth = '';

    public string $filterSemester = '1';

    public string $filterSemesterYear = '';

    public string $filterYear = '';

    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public bool $showDeleteModal = false;

    #[Locked]
    public ?int $editingJournalId = null;

    #[Locked]
    public ?int $deletingJournalId = null;

    public string $editDate = '';

    public string $editAccountId = '';

    public string $editDescription = '';

    public mixed $editAmount = '';

    /**
     * Enforce role and scope authorization on every Livewire request,
     * not just during initial mount.
     */
    public function boot(): void
    {
        $this->authorizeAccess();
    }

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->initializeScope();

        $today = Carbon::today();
        $this->transactionDate = $today->format('Y-m-d');
        $this->initializePeriodFilters($today);
        $this->addItem();
    }

    public function addItem(): void
    {
        $this->items[] = [
            'account_id' => '',
            'description' => '',
            'amount' => '',
        ];
    }

    public function removeItem(int $index): void
    {
        array_splice($this->items, $index, 1);
        $this->recalculateTotal();
    }

    public function updatedItems(): void
    {
        $this->recalculateTotal();
    }

    public function openCreateModal(): void
    {
        $this->resetErrorBag();
        $this->reset(['items', 'totalExpense']);
        $this->transactionDate = Carbon::today()->format('Y-m-d');
        $this->addItem();
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetErrorBag();
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->reset(['editingJournalId', 'editAccountId', 'editDescription', 'editAmount', 'editDate']);
        $this->resetErrorBag();
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingJournalId = null;
    }

    public function resetFilter(): void
    {
        $this->initializePeriodFilters(Carbon::today());
    }

    public function submit(): void
    {
        foreach ($this->items as $index => $item) {
            $this->items[$index]['amount'] = Rupiah::parse($item['amount'] ?? null);
            $this->items[$index]['description'] = trim((string) ($item['description'] ?? ''));
        }

        $validated = $this->validate([
            'transactionDate' => ['required', 'date', 'date_format:Y-m-d', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.account_id' => ['required', $this->expenseAccountRule()],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.amount' => ['required', 'numeric', 'min:1', 'max:9999999999999'],
        ], [
            'transactionDate.required' => 'Tanggal pengeluaran wajib diisi.',
            'transactionDate.date' => 'Format tanggal pengeluaran tidak valid.',
            'transactionDate.date_format' => 'Format tanggal pengeluaran tidak valid.',
            'transactionDate.before_or_equal' => 'Tanggal pengeluaran tidak boleh melebihi hari ini.',
            'items.required' => 'Minimal satu item pengeluaran harus diisi.',
            'items.*.account_id.required' => 'Pilih jenis biaya untuk setiap item.',
            'items.*.account_id.exists' => 'Jenis biaya yang dipilih tidak valid.',
            'items.*.description.required' => 'Keterangan wajib diisi untuk setiap item.',
            'items.*.amount.required' => 'Nominal wajib diisi untuk setiap item.',
            'items.*.amount.min' => 'Nominal harus lebih dari 0.',
            'items.*.amount.max' => 'Nominal terlalu besar.',
        ]);

        $validItems = array_values(array_filter(
            $validated['items'],
            fn (array $item): bool => (float) $item['amount'] > 0 && ! empty($item['account_id'])
        ));

        if ($validItems === []) {
            $message = 'Minimal satu item pengeluaran dengan nominal valid harus diisi.';
            $this->addError('items', $message);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal menyimpan', text: $message);

            return;
        }

        $date = SafeDates::day($validated['transactionDate']);
        $formattedDate = $date->format('Y-m-d');
        $prefix = $this->voucherPrefix();

        try {
            VoucherNumber::withScopeLocks([[$prefix, $date->format('Y-m'), $this->unitId]], function () use ($prefix, $formattedDate, $validItems): void {
                DB::transaction(function () use ($prefix, $formattedDate, $validItems): void {
                    $cashAccountId = (int) Account::where('code', self::CASH_ACCOUNT_CODE)->firstOrFail(['id'])->id;
                    $voucherBatch = VoucherNumber::nextBatch($prefix, $formattedDate, count($validItems), $this->unitId);
                    $dailyTransactionId = $this->resolveDailyTransactionId($formattedDate);
                    $timestamp = now()->toDateTimeString();

                    $rows = [];
                    $totalAmount = 0.0;

                    foreach ($validItems as $index => $item) {
                        $amount = (float) $item['amount'];
                        $voucherNumber = $voucherBatch[$index];
                        $description = trim((string) $item['description']);
                        $totalAmount += $amount;

                        $rows[] = [
                            'voucher_number' => $voucherNumber,
                            'transaction_date' => $formattedDate,
                            'description' => $description,
                            'account_id' => (int) $item['account_id'],
                            'debit' => $amount,
                            'credit' => 0,
                            'daily_transaction_id' => $dailyTransactionId,
                            'business_unit_id' => $this->unitId,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];

                        $rows[] = [
                            'voucher_number' => $voucherNumber,
                            'transaction_date' => $formattedDate,
                            'description' => $description,
                            'account_id' => $cashAccountId,
                            'debit' => 0,
                            'credit' => $amount,
                            'daily_transaction_id' => $dailyTransactionId,
                            'business_unit_id' => $this->unitId,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    }

                    JournalEntry::insert($rows);
                    $this->afterExpenseCreated($dailyTransactionId, $totalAmount);
                });
            });
        } catch (\RuntimeException $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal menyimpan', text: $e->getMessage());

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal menyimpan', text: 'Terjadi kesalahan saat menyimpan data pengeluaran.');

            return;
        }

        $this->dispatch('swal-alert', icon: 'success', title: 'Berhasil', text: 'Pengeluaran berhasil dicatat!');

        $this->reset(['items', 'totalExpense']);
        $this->transactionDate = Carbon::today()->format('Y-m-d');
        $this->addItem();
        $this->showCreateModal = false;
    }

    public function editHistory(int $journalId): void
    {
        $group = $this->historyGroup($journalId);
        $debitJournal = $group->first(fn (JournalEntry $row): bool => $row->debit > 0);

        if (! $debitJournal) {
            return;
        }

        $this->resetErrorBag();
        $this->editingJournalId = $debitJournal->id;
        $this->editDate = $debitJournal->transaction_date->format('Y-m-d');
        $this->editAccountId = (string) $debitJournal->account_id;
        $this->editDescription = $debitJournal->description;
        $this->editAmount = $debitJournal->debit;
        $this->showEditModal = true;
    }

    public function updateHistory(): void
    {
        if (! $this->editingJournalId) {
            return;
        }

        $this->editAmount = Rupiah::parse($this->editAmount);
        $this->editDescription = trim($this->editDescription);

        $validated = $this->validate([
            'editDate' => ['required', 'date', 'date_format:Y-m-d', 'before_or_equal:today'],
            'editAccountId' => ['required', $this->expenseAccountRule()],
            'editDescription' => ['required', 'string', 'max:500'],
            'editAmount' => ['required', 'numeric', 'min:1', 'max:9999999999999'],
        ], [
            'editDate.required' => 'Tanggal pengeluaran wajib diisi.',
            'editDate.date' => 'Format tanggal pengeluaran tidak valid.',
            'editDate.date_format' => 'Format tanggal pengeluaran tidak valid.',
            'editDate.before_or_equal' => 'Tanggal pengeluaran tidak boleh melebihi hari ini.',
            'editAccountId.required' => 'Pilih jenis biaya.',
            'editAccountId.exists' => 'Jenis biaya yang dipilih tidak valid.',
            'editDescription.required' => 'Keterangan wajib diisi.',
            'editDescription.max' => 'Keterangan terlalu panjang.',
            'editAmount.required' => 'Nominal wajib diisi.',
            'editAmount.min' => 'Nominal harus lebih dari 0.',
            'editAmount.max' => 'Nominal terlalu besar.',
        ]);

        $anchor = $this->findScopedExpenseAnchor($this->editingJournalId);

        if (! $anchor) {
            return;
        }

        $newDate = SafeDates::day($validated['editDate'])->format('Y-m-d');
        $newMonth = substr($newDate, 0, 7);
        $anchorPrefix = $this->resolveVoucherPrefix((string) $anchor->voucher_number);
        $anchorMonth = $anchor->transaction_date->format('Y-m');

        $scopes = [];
        if ($anchorPrefix !== null) {
            $scopes[] = [$anchorPrefix, $anchorMonth, $this->unitId];
            if ($newMonth !== $anchorMonth) {
                $scopes[] = [$anchorPrefix, $newMonth, $this->unitId];
            }
        }

        try {
            VoucherNumber::withScopeLocks($scopes, function () use ($validated, $newDate, $newMonth): void {
                DB::transaction(function () use ($validated, $newDate, $newMonth): void {
                    $journals = $this->historyGroup((int) $this->editingJournalId, lockForUpdate: true);
                    if ($journals->isEmpty()) {
                        return;
                    }

                    $oldTotal = (float) $journals->sum('debit');
                    $firstJournal = $journals->first();
                    $oldDailyTransactionId = $firstJournal->daily_transaction_id;
                    $prefix = $this->resolveVoucherPrefix((string) $firstJournal->voucher_number);
                    $oldDate = $firstJournal->transaction_date->format('Y-m-d');
                    $oldMonth = substr($oldDate, 0, 7);
                    $cashAccountId = (int) Account::where('code', self::CASH_ACCOUNT_CODE)->firstOrFail(['id'])->id;
                    $newDailyTransactionId = $newDate !== $oldDate
                        ? $this->resolveDailyTransactionId($newDate)
                        : $oldDailyTransactionId;

                    // Reserve a collision-free voucher number in the destination month
                    // before moving so an identically described voucher is never merged.
                    $targetVoucherNumber = ($prefix !== null && $newMonth !== $oldMonth)
                        ? VoucherNumber::nextBatch($prefix, $newDate, 1, $this->unitId)[0]
                        : null;

                    $newAmount = (float) $validated['editAmount'];
                    $expenseAccountId = (int) $validated['editAccountId'];
                    $description = trim($validated['editDescription']);

                    foreach ($journals as $journal) {
                        $isDebit = $journal->debit > 0;
                        $payload = [
                            'transaction_date' => $newDate,
                            'description' => $description,
                            'account_id' => $isDebit ? $expenseAccountId : $cashAccountId,
                            'debit' => $isDebit ? $newAmount : 0,
                            'credit' => $isDebit ? 0 : $newAmount,
                            'daily_transaction_id' => $newDailyTransactionId,
                        ];

                        if ($targetVoucherNumber !== null) {
                            $payload['voucher_number'] = $targetVoucherNumber;
                        }

                        $journal->update($payload);
                    }

                    $this->afterExpenseUpdated($oldDailyTransactionId, $newDailyTransactionId, $oldTotal, $newAmount);

                    if ($prefix !== null && $newMonth !== $oldMonth) {
                        VoucherNumber::renumberScope($prefix, $oldMonth, $this->unitId);
                        VoucherNumber::renumberScope($prefix, $newMonth, $this->unitId);
                    } elseif ($prefix !== null && $newDate !== $oldDate) {
                        VoucherNumber::renumberScope($prefix, $newMonth, $this->unitId);
                    }
                });
            });
        } catch (\RuntimeException $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal memperbarui', text: $e->getMessage());

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal memperbarui', text: 'Terjadi kesalahan saat memperbarui data pengeluaran.');

            return;
        }

        $this->showEditModal = false;
        $this->reset(['editingJournalId', 'editAccountId', 'editDescription', 'editAmount', 'editDate']);

        $this->dispatch('swal-alert', icon: 'success', title: 'Berhasil', text: 'Data pengeluaran berhasil diperbarui.');
    }

    public function confirmDelete(int $journalId): void
    {
        if (! $this->findScopedExpenseAnchor($journalId)) {
            return;
        }

        $this->deletingJournalId = $journalId;
        $this->showDeleteModal = true;
    }

    public function executeDelete(): void
    {
        if (! $this->deletingJournalId) {
            return;
        }

        $deleted = $this->deleteHistory($this->deletingJournalId, false);

        $this->showDeleteModal = false;
        $this->deletingJournalId = null;

        if ($deleted) {
            $this->dispatch('swal-alert', icon: 'success', title: 'Berhasil', text: 'Data pengeluaran berhasil dihapus.');
        }
    }

    public function deleteHistory(int $journalId, bool $showToast = true): bool
    {
        $anchor = $this->findScopedExpenseAnchor($journalId);

        if (! $anchor) {
            return false;
        }

        $anchorPrefix = $this->resolveVoucherPrefix((string) $anchor->voucher_number);
        $anchorMonth = $anchor->transaction_date->format('Y-m');
        $scopes = $anchorPrefix !== null ? [[$anchorPrefix, $anchorMonth, $this->unitId]] : [];

        try {
            VoucherNumber::withScopeLocks($scopes, function () use ($journalId): void {
                DB::transaction(function () use ($journalId): void {
                    $journals = $this->historyGroup($journalId, lockForUpdate: true);
                    if ($journals->isEmpty()) {
                        return;
                    }

                    $totalDebit = (float) $journals->sum('debit');
                    $firstJournal = $journals->first();
                    $dailyTransactionId = $firstJournal->daily_transaction_id;
                    $prefix = $this->resolveVoucherPrefix((string) $firstJournal->voucher_number);
                    $month = $firstJournal->transaction_date->format('Y-m');

                    JournalEntry::whereIn('id', $journals->pluck('id')->all())->delete();

                    $this->afterExpenseDeleted($dailyTransactionId, $totalDebit);

                    if ($prefix !== null) {
                        VoucherNumber::renumberScope($prefix, $month, $this->unitId);
                    }
                });
            });
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal menghapus', text: 'Terjadi kesalahan saat menghapus data pengeluaran.');

            return false;
        }

        if ($showToast) {
            $this->dispatch('swal-alert', icon: 'success', title: 'Berhasil', text: 'Data pengeluaran berhasil dihapus.');
        }

        return true;
    }

    public function updatedFilterMode(): void
    {
        $this->normalizeFilterPeriod();
    }

    /**
     * Force the active filter period back inside what can exist today. Applied on
     * mount and on every period change so a forged payload (future semester,
     * semester 2 before July, year ahead) collapses to the current period.
     */
    protected function normalizeFilterPeriod(): void
    {
        $this->filterDate = SafeDates::day($this->filterDate)->format('Y-m-d');
        $this->filterMonth = SafeDates::month($this->filterMonth)->format('Y-m');
        $this->filterSemesterYear = (string) SafeDates::year($this->filterSemesterYear);
        $this->filterSemester = SafeDates::semester($this->filterSemester, $this->filterSemesterYear);
        $this->filterYear = (string) SafeDates::year($this->filterYear);
    }

    public function updatedFilterDate(): void
    {
        $this->filterDate = SafeDates::day($this->filterDate)->format('Y-m-d');
    }

    public function updatedFilterMonth(): void
    {
        $this->filterMonth = SafeDates::month($this->filterMonth)->format('Y-m');
    }

    public function updatedFilterSemesterYear(): void
    {
        $this->filterSemesterYear = (string) SafeDates::year($this->filterSemesterYear);
        $this->filterSemester = SafeDates::semester($this->filterSemester, $this->filterSemesterYear);
    }

    public function updatedFilterSemester(): void
    {
        $this->filterSemester = SafeDates::semester($this->filterSemester, $this->filterSemesterYear);
    }

    public function updatedFilterYear(): void
    {
        $this->filterYear = (string) SafeDates::year($this->filterYear);
    }

    /**
     * @return EloquentCollection<int, JournalEntry>
     */
    #[Computed]
    public function history(): EloquentCollection
    {
        [$rangeStart, $exclusiveEnd] = $this->resolveHistoryDateBounds();

        return JournalEntry::query()
            ->select(['id', 'voucher_number', 'transaction_date', 'description', 'account_id', 'debit', 'business_unit_id'])
            ->with('account:id,code,name')
            ->when(
                $this->unitId !== null,
                fn (Builder $query): Builder => $query->where('business_unit_id', $this->unitId),
                fn (Builder $query): Builder => $query->whereNull('business_unit_id')
            )
            ->where('credit', 0)
            ->where('voucher_number', 'like', 'K%')
            ->where('transaction_date', '>=', $rangeStart)
            ->where('transaction_date', '<', $exclusiveEnd)
            ->orderByRaw('LENGTH(voucher_number) ASC')
            ->orderBy('voucher_number')
            ->limit(self::HISTORY_LIMIT)
            ->get();
    }

    #[Computed]
    public function historyTotal(): float
    {
        return (float) $this->history->sum('debit');
    }

    /**
     * @return EloquentCollection<int, Account>
     */
    #[Computed]
    public function expenseAccounts(): EloquentCollection
    {
        return Account::query()
            ->select(['id', 'code', 'name'])
            ->where('type', 'beban')
            ->orderBy('code')
            ->get();
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    #[Computed]
    public function expenseAccountOptions(): array
    {
        return array_values(
            $this->expenseAccounts
                ->map(fn (Account $account): array => [
                    'id' => (string) $account->id,
                    'label' => $account->code.' - '.$account->name,
                ])
                ->all()
        );
    }

    public function render(): View
    {
        return view($this->viewName(), [
            'expenseAccounts' => $this->expenseAccounts,
            'expenseAccountOptions' => $this->expenseAccountOptions,
            'history' => $this->history,
            'historyTotal' => $this->historyTotal,
        ]);
    }

    abstract protected function authorizeAccess(): void;

    abstract protected function initializeScope(): void;

    abstract protected function voucherPrefix(): string;

    /**
     * @return view-string
     */
    abstract protected function viewName(): string;

    protected function resolveDailyTransactionId(string $transactionDate): ?int
    {
        return null;
    }

    protected function afterExpenseCreated(?int $dailyTransactionId, float $totalAmount): void {}

    protected function afterExpenseUpdated(?int $oldDailyTransactionId, ?int $newDailyTransactionId, float $oldAmount, float $newAmount): void {}

    protected function afterExpenseDeleted(?int $dailyTransactionId, float $deletedAmount): void {}

    protected function expenseAccountRule(): Exists
    {
        return Rule::exists('accounts', 'id')->where('type', 'beban');
    }

    protected function resolveVoucherPrefix(string $voucherNumber): ?string
    {
        $expectedPrefix = $this->voucherPrefix();

        return VoucherNumber::sequenceOf($voucherNumber, $expectedPrefix) !== null
            ? $expectedPrefix
            : VoucherNumber::prefixOf($voucherNumber);
    }

    /**
     * Locate a single expense anchor strictly within this component's unit and
     * cash-out (K%) boundary to prevent cross-type or cross-unit IDOR.
     */
    private function findScopedExpenseAnchor(int $journalId, bool $lockForUpdate = false): ?JournalEntry
    {
        $query = JournalEntry::query()
            ->where('id', $journalId)
            ->when(
                $this->unitId !== null,
                fn (Builder $q): Builder => $q->where('business_unit_id', $this->unitId),
                fn (Builder $q): Builder => $q->whereNull('business_unit_id')
            )
            ->where('voucher_number', 'like', 'K%');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * Retrieve the debit/credit pair belonging to a single logical expense voucher
     * within the same month, unit, daily transaction, and description.
     *
     * @return EloquentCollection<int, JournalEntry>
     */
    private function historyGroup(int $journalId, bool $lockForUpdate = false): EloquentCollection
    {
        $anchor = $this->findScopedExpenseAnchor($journalId, $lockForUpdate);

        if (! $anchor) {
            return new EloquentCollection;
        }

        $monthStart = $anchor->transaction_date->copy()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();

        $query = JournalEntry::query()
            ->where('voucher_number', $anchor->voucher_number)
            ->when(
                $this->unitId !== null,
                fn (Builder $q): Builder => $q->where('business_unit_id', $this->unitId),
                fn (Builder $q): Builder => $q->whereNull('business_unit_id')
            )
            ->where('transaction_date', '>=', $monthStart->format('Y-m-d'))
            ->where('transaction_date', '<', $nextMonthStart->format('Y-m-d'))
            ->when(
                $anchor->daily_transaction_id !== null,
                fn (Builder $q): Builder => $q->where('daily_transaction_id', $anchor->daily_transaction_id),
                fn (Builder $q): Builder => $q->whereNull('daily_transaction_id')
            )
            ->where('description', $anchor->description)
            ->orderBy('id');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    private function initializePeriodFilters(Carbon $today): void
    {
        $this->filterMode = 'daily';
        $this->filterDate = $today->format('Y-m-d');
        $this->filterMonth = $today->format('Y-m');
        $this->filterSemester = SafeDates::canOpenSemester2() ? '2' : '1';
        $this->filterSemesterYear = $today->format('Y');
        $this->filterYear = $today->format('Y');
    }

    private function recalculateTotal(): void
    {
        $total = 0.0;

        foreach ($this->items as $item) {
            $total += Rupiah::parse($item['amount'] ?? null);
        }

        $this->totalExpense = $total;
    }

    /**
     * Resolve SARGable half-open [start, exclusiveEnd) bounds for the active filter.
     *
     * @return array{0: string, 1: string}
     */
    private function resolveHistoryDateBounds(): array
    {
        return match ($this->filterMode) {
            'monthly' => (function (): array {
                $start = SafeDates::month($this->filterMonth)->startOfMonth();

                return [$start->format('Y-m-d'), $start->copy()->addMonth()->format('Y-m-d')];
            })(),
            'semester' => (function (): array {
                $year = SafeDates::year($this->filterSemesterYear);
                $startMonth = $this->filterSemester === '1' ? 1 : 7;
                $start = Carbon::create($year, $startMonth, 1)->startOfMonth();

                return [$start->format('Y-m-d'), $start->copy()->addMonths(6)->format('Y-m-d')];
            })(),
            'yearly' => (function (): array {
                $year = SafeDates::year($this->filterYear);
                $start = Carbon::create($year, 1, 1)->startOfDay();

                return [$start->format('Y-m-d'), $start->copy()->addYear()->format('Y-m-d')];
            })(),
            default => (function (): array {
                $start = SafeDates::day($this->filterDate)->startOfDay();

                return [$start->format('Y-m-d'), $start->copy()->addDay()->format('Y-m-d')];
            })(),
        };
    }
}
