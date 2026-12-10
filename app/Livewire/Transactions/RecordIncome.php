<?php

namespace App\Livewire\Transactions;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Support\Rupiah;
use App\Support\SafeDates;
use App\Support\VoucherNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read EloquentCollection<int, JournalEntry> $history
 * @property-read float $historyTotal
 * @property-read EloquentCollection<int, Account> $revenueAccounts
 * @property-read list<array{id: string, label: string}> $revenueAccountOptions
 */
#[Layout('layouts.app')]
#[Title('Catat Pendapatan')]
class RecordIncome extends Component
{
    public string $transactionDate = '';

    /** @var array<int, array{account_id: string|int|null, description: string|null, amount: string|float|int|null}> */
    public array $items = [];

    public float $totalIncome = 0;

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

    public function boot(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->hasAnyRole(['direktur_bumdes', 'sekretaris', 'bendahara'])) {
            abort(403, 'Akses ditolak.');
        }
    }

    private function revenueAccountRule(): Exists
    {
        return Rule::exists('accounts', 'id')
            ->whereIn('type', ['pendapatan', 'pendapatan_lain'])
            ->whereNot('code', '4-4000');
    }

    public function mount(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->hasAnyRole(['direktur_bumdes', 'sekretaris', 'bendahara'])) {
            abort(403, 'Akses ditolak.');
        }

        $today = Carbon::today();
        $this->transactionDate = $today->format('Y-m-d');

        // Filter defaults only seed a fresh visit; they must not overwrite values
        // passed in on mount (used by tests and deep links). The properties default
        // to empty strings, so `blank()` decides instead of a null-only check.
        $this->filterMode = $this->filterMode ?: 'daily';
        $this->filterDate = $this->filterDate ?: $today->format('Y-m-d');
        $this->filterMonth = $this->filterMonth ?: $today->format('Y-m');
        $this->filterSemester = $this->filterSemester ?: (SafeDates::canOpenSemester2() ? '2' : '1');
        $this->filterSemesterYear = $this->filterSemesterYear ?: $today->format('Y');
        $this->filterYear = $this->filterYear ?: $today->format('Y');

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
        $this->calculateTotal();
    }

    public function updatedItems(): void
    {
        $this->calculateTotal();
    }

    public function openCreateModal(): void
    {
        $this->resetErrorBag();
        $this->reset(['items', 'totalIncome']);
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
        $today = Carbon::today();
        $this->filterMode = 'daily';
        $this->filterDate = $today->format('Y-m-d');
        $this->filterMonth = $today->format('Y-m');
        $this->filterSemester = SafeDates::canOpenSemester2() ? '2' : '1';
        $this->filterSemesterYear = $today->format('Y');
        $this->filterYear = $today->format('Y');
    }

    private function calculateTotal(): void
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += Rupiah::parse($item['amount'] ?? null);
        }
        $this->totalIncome = $total;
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
            'items.*.account_id' => ['required', $this->revenueAccountRule()],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.amount' => ['required', 'numeric', 'min:1', 'max:9999999999999'],
        ], [
            'transactionDate.required' => 'Tanggal transaksi wajib diisi.',
            'transactionDate.date' => 'Format tanggal transaksi tidak valid.',
            'transactionDate.date_format' => 'Format tanggal transaksi tidak valid.',
            'transactionDate.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
            'items.required' => 'Minimal satu item pendapatan harus diisi.',
            'items.*.account_id.required' => 'Pilih akun pendapatan untuk setiap item.',
            'items.*.account_id.exists' => 'Akun pendapatan yang dipilih tidak valid.',
            'items.*.description.required' => 'Keterangan wajib diisi untuk setiap item.',
            'items.*.description.max' => 'Keterangan terlalu panjang.',
            'items.*.amount.required' => 'Nominal wajib diisi untuk setiap item.',
            'items.*.amount.min' => 'Nominal harus lebih dari 0.',
            'items.*.amount.max' => 'Nominal terlalu besar.',
        ]);

        $validItems = array_values(array_filter(
            $validated['items'],
            fn (array $item): bool => (float) $item['amount'] > 0 && ! empty($item['account_id'])
        ));

        if ($validItems === []) {
            $this->addError('items', 'Minimal satu item pendapatan dengan nominal valid harus diisi.');
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal menyimpan', text: 'Minimal satu item pendapatan dengan nominal valid harus diisi.');

            return;
        }

        $date = SafeDates::day($validated['transactionDate']);
        $formattedDate = $date->format('Y-m-d');

        try {
            VoucherNumber::withScopeLocks([['DBM', $date->format('Y-m'), null]], function () use ($formattedDate, $validItems): void {
                DB::transaction(function () use ($formattedDate, $validItems): void {
                    $cashAccountId = (int) Account::where('code', '1-1100')->firstOrFail(['id'])->id;
                    $voucherBatch = VoucherNumber::nextBatch('DBM', $formattedDate, count($validItems), null);
                    $timestamp = now()->toDateTimeString();

                    $rows = [];

                    foreach ($validItems as $index => $item) {
                        $itemAmount = (float) $item['amount'];
                        $voucherIdentifier = $voucherBatch[$index];
                        $description = trim((string) $item['description']);

                        // 1. Debit to Cash (1-1100)
                        $rows[] = [
                            'voucher_number' => $voucherIdentifier,
                            'transaction_date' => $formattedDate,
                            'description' => $description,
                            'account_id' => $cashAccountId,
                            'debit' => $itemAmount,
                            'credit' => 0,
                            'daily_transaction_id' => null,
                            'business_unit_id' => null,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];

                        // 2. Credit to Revenue Account
                        $rows[] = [
                            'voucher_number' => $voucherIdentifier,
                            'transaction_date' => $formattedDate,
                            'description' => $description,
                            'account_id' => (int) $item['account_id'],
                            'debit' => 0,
                            'credit' => $itemAmount,
                            'daily_transaction_id' => null,
                            'business_unit_id' => null,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    }

                    JournalEntry::insert($rows);
                });
            });
        } catch (\RuntimeException $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal menyimpan', text: $e->getMessage());

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal menyimpan', text: 'Terjadi kesalahan saat menyimpan data pendapatan.');

            return;
        }

        $this->dispatch('swal-alert', icon: 'success', title: 'Berhasil', text: 'Pendapatan BUMDes berhasil dicatat!');

        $this->reset(['items', 'totalIncome']);
        $this->transactionDate = Carbon::today()->format('Y-m-d');
        $this->addItem();
        $this->showCreateModal = false;
    }

    /**
     * @return EloquentCollection<int, JournalEntry>
     */
    private function historyGroup(int $journalId, bool $lockForUpdate = false): EloquentCollection
    {
        $anchorQuery = JournalEntry::where('id', $journalId)
            ->whereNull('business_unit_id')
            ->whereNull('daily_transaction_id')
            ->where('voucher_number', 'like', 'DBM%');

        if ($lockForUpdate) {
            $anchorQuery->lockForUpdate();
        }

        $anchor = $anchorQuery->first();

        if (! $anchor) {
            return new EloquentCollection;
        }

        $monthStart = $anchor->transaction_date->copy()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();

        $groupQuery = JournalEntry::where('voucher_number', $anchor->voucher_number)
            ->whereNull('business_unit_id')
            ->whereNull('daily_transaction_id')
            ->where('transaction_date', '>=', $monthStart->format('Y-m-d'))
            ->where('transaction_date', '<', $nextMonthStart->format('Y-m-d'))
            ->where('description', $anchor->description)
            ->orderBy('id');

        if ($lockForUpdate) {
            $groupQuery->lockForUpdate();
        }

        return $groupQuery->get();
    }

    public function editHistory(int $journalId): void
    {
        $group = $this->historyGroup($journalId);
        $revenueJournal = $group->first(fn (JournalEntry $row): bool => $row->credit > 0);

        if (! $revenueJournal) {
            return;
        }

        $this->resetErrorBag();
        $this->editingJournalId = $journalId;
        $this->editDate = $revenueJournal->transaction_date->format('Y-m-d');
        $this->editAccountId = (string) $revenueJournal->account_id;
        $this->editDescription = $revenueJournal->description;
        $this->editAmount = $revenueJournal->credit;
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
            'editAccountId' => ['required', $this->revenueAccountRule()],
            'editDescription' => ['required', 'string', 'max:500'],
            'editAmount' => ['required', 'numeric', 'min:1', 'max:9999999999999'],
        ], [
            'editDate.required' => 'Tanggal transaksi wajib diisi.',
            'editDate.date' => 'Format tanggal transaksi tidak valid.',
            'editDate.date_format' => 'Format tanggal transaksi tidak valid.',
            'editDate.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
            'editAccountId.required' => 'Pilih akun pendapatan.',
            'editAccountId.exists' => 'Akun pendapatan yang dipilih tidak valid.',
            'editDescription.required' => 'Keterangan wajib diisi.',
            'editDescription.max' => 'Keterangan terlalu panjang.',
            'editAmount.required' => 'Nominal wajib diisi.',
            'editAmount.min' => 'Nominal harus lebih dari 0.',
            'editAmount.max' => 'Nominal terlalu besar.',
        ]);

        $anchor = JournalEntry::where('id', $this->editingJournalId)
            ->whereNull('business_unit_id')
            ->whereNull('daily_transaction_id')
            ->where('voucher_number', 'like', 'DBM%')
            ->first();

        if (! $anchor) {
            return;
        }

        $newDate = SafeDates::day($validated['editDate'])->format('Y-m-d');
        $newMonth = substr($newDate, 0, 7);
        $anchorPrefix = VoucherNumber::prefixOf((string) $anchor->voucher_number);
        $anchorMonth = $anchor->transaction_date->format('Y-m');

        $scopes = [];
        if ($anchorPrefix !== null) {
            $scopes[] = [$anchorPrefix, $anchorMonth, null];
            if ($newMonth !== $anchorMonth) {
                $scopes[] = [$anchorPrefix, $newMonth, null];
            }
        }

        try {
            VoucherNumber::withScopeLocks($scopes, function () use ($validated, $newDate, $newMonth): void {
                DB::transaction(function () use ($validated, $newDate, $newMonth): void {
                    $journals = $this->historyGroup((int) $this->editingJournalId, lockForUpdate: true);
                    if ($journals->isEmpty()) {
                        return;
                    }

                    $firstJournal = $journals->first();
                    $prefix = VoucherNumber::prefixOf((string) $firstJournal->voucher_number);
                    $oldDate = $firstJournal->transaction_date->format('Y-m-d');
                    $oldMonth = substr($oldDate, 0, 7);
                    $cashAccountId = (int) Account::where('code', '1-1100')->firstOrFail(['id'])->id;

                    $targetVoucherNumber = ($prefix !== null && $newMonth !== $oldMonth)
                        ? VoucherNumber::nextBatch($prefix, $newDate, 1, null)[0]
                        : null;

                    $description = trim($validated['editDescription']);

                    foreach ($journals as $j) {
                        $isCash = $j->debit > 0;
                        $payload = [
                            'transaction_date' => $newDate,
                            'description' => $description,
                            'account_id' => $isCash ? $cashAccountId : (int) $validated['editAccountId'],
                            'debit' => $isCash ? $validated['editAmount'] : 0,
                            'credit' => $isCash ? 0 : $validated['editAmount'],
                        ];

                        if ($targetVoucherNumber !== null) {
                            $payload['voucher_number'] = $targetVoucherNumber;
                        }

                        $j->update($payload);
                    }

                    if ($prefix !== null && $newMonth !== $oldMonth) {
                        VoucherNumber::renumberScope($prefix, $oldMonth, null);
                        VoucherNumber::renumberScope($prefix, $newMonth, null);
                    } elseif ($prefix !== null && $newDate !== $oldDate) {
                        VoucherNumber::renumberScope($prefix, $newMonth, null);
                    }
                });
            });
        } catch (\RuntimeException $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal memperbarui', text: $e->getMessage());

            return;
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('swal-alert', icon: 'error', title: 'Gagal memperbarui', text: 'Terjadi kesalahan saat memperbarui data pendapatan.');

            return;
        }

        $this->showEditModal = false;
        $this->reset(['editingJournalId', 'editAccountId', 'editDescription', 'editAmount', 'editDate']);

        $this->dispatch('swal-alert', icon: 'success', title: 'Berhasil', text: 'Data pendapatan berhasil diperbarui.');
    }

    public function confirmDelete(int $journalId): void
    {
        $exists = JournalEntry::where('id', $journalId)
            ->whereNull('business_unit_id')
            ->whereNull('daily_transaction_id')
            ->where('voucher_number', 'like', 'DBM%')
            ->exists();

        if (! $exists) {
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

        $anchor = JournalEntry::where('id', $this->deletingJournalId)
            ->whereNull('business_unit_id')
            ->whereNull('daily_transaction_id')
            ->where('voucher_number', 'like', 'DBM%')
            ->first();

        $deleted = false;

        if ($anchor) {
            $anchorPrefix = VoucherNumber::prefixOf((string) $anchor->voucher_number);
            $anchorMonth = $anchor->transaction_date->format('Y-m');
            $scopes = $anchorPrefix !== null ? [[$anchorPrefix, $anchorMonth, null]] : [];

            try {
                $deleted = VoucherNumber::withScopeLocks($scopes, function (): bool {
                    return DB::transaction(function (): bool {
                        $journals = $this->historyGroup((int) $this->deletingJournalId, lockForUpdate: true);
                        if ($journals->isEmpty()) {
                            return false;
                        }

                        $firstJournal = $journals->first();
                        $prefix = VoucherNumber::prefixOf((string) $firstJournal->voucher_number);
                        $month = $firstJournal->transaction_date->format('Y-m');

                        JournalEntry::whereIn('id', $journals->pluck('id')->all())->delete();

                        if ($prefix !== null) {
                            VoucherNumber::renumberScope($prefix, $month, null);
                        }

                        return true;
                    });
                });
            } catch (\Throwable $e) {
                report($e);
                $this->dispatch('swal-alert', icon: 'error', title: 'Gagal menghapus', text: 'Terjadi kesalahan saat menghapus data pendapatan.');

                return;
            }
        }

        $this->showDeleteModal = false;
        $this->deletingJournalId = null;

        if ($deleted) {
            $this->dispatch('swal-alert', icon: 'success', title: 'Berhasil', text: 'Data pendapatan berhasil dihapus.');
        }
    }

    public function updatedFilterMode(): void
    {
        // Nothing to default: the period fields are always kept inside the
        // window that can exist today by the updating* hooks below.
    }

    /**
     * Force each filter period back inside what can exist today, so a forged
     * payload (future day/month, semester 2 before July, year ahead) collapses
     * to a real period instead of an empty or impossible listing.
     */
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
        [$rangeStart, $exclusiveEnd] = match ($this->filterMode) {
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

        return JournalEntry::query()
            ->select(['id', 'voucher_number', 'transaction_date', 'description', 'account_id', 'credit', 'business_unit_id'])
            ->with('account:id,code,name')
            ->whereNull('business_unit_id')
            ->whereNull('daily_transaction_id')
            ->where('voucher_number', 'like', 'DBM%')
            ->where('credit', '>', 0)
            ->where('transaction_date', '>=', $rangeStart)
            ->where('transaction_date', '<', $exclusiveEnd)
            ->orderByRaw('LENGTH(voucher_number) ASC')
            ->orderBy('voucher_number')
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();
    }

    #[Computed]
    public function historyTotal(): float
    {
        return (float) $this->history->sum('credit');
    }

    /**
     * @return EloquentCollection<int, Account>
     */
    #[Computed]
    public function revenueAccounts(): EloquentCollection
    {
        return Account::query()
            ->select(['id', 'code', 'name'])
            ->whereIn('type', ['pendapatan', 'pendapatan_lain'])
            ->where('code', '!=', '4-4000')
            ->orderBy('code')
            ->get();
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    #[Computed]
    public function revenueAccountOptions(): array
    {
        return array_values(
            $this->revenueAccounts
                ->map(fn (Account $account): array => [
                    'id' => (string) $account->id,
                    'label' => $account->code.' - '.$account->name,
                ])
                ->all()
        );
    }

    public function render(): View
    {
        return view('livewire.transactions.record-income', [
            'revenueAccounts' => $this->revenueAccounts,
            'revenueAccountOptions' => $this->revenueAccountOptions,
            'history' => $this->history,
            'historyTotal' => $this->historyTotal,
        ]);
    }
}
