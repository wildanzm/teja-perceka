<?php

namespace App\Livewire\UnitHead;

use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\DailyTransaction;
use App\Models\JournalEntry;
use App\Models\TransactionCategory;
use App\Models\TransactionItem;
use App\Models\User;
use App\Support\Rupiah;
use App\Support\SafeDates;
use App\Support\VoucherNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * @property-read EloquentCollection<int, TransactionCategory> $categoryList
 */
class RecordDailyTransaction extends Component
{
    #[Locked]
    public ?int $unitId = null;

    #[Locked]
    public ?BusinessUnit $unit = null;

    public string $transactionDate = '';

    #[Locked]
    public ?string $endDate = null;

    #[Locked]
    public bool $isWeekly = false;

    /** When set, the component is in edit mode for this DailyTransaction ID. */
    #[Locked]
    public ?int $editId = null;

    #[Locked]
    public bool $isEditing = false;

    /**
     * Holds the input state of each category.
     *
     * @var array<int, array{type: string, quantity: string|int|null, amount: string|float|null, active: bool, subtotal: float|int}>
     */
    public array $inputs = [];

    public bool $alreadySubmitted = false;

    public bool $showDuplicateError = false;

    public float $totalIncome = 0;

    public function boot(): void
    {
        $this->authorizeUnitHead();
    }

    private function authorizeUnitHead(): User
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole('kepala_unit') || ! $user->business_unit_id) {
            abort(403, 'Akses ditolak. Anda bukan kepala unit yang valid.');
        }

        if ($this->unitId !== null && $this->unitId !== $user->business_unit_id) {
            abort(403, 'Akses ditolak.');
        }

        return $user;
    }

    public function mount(?int $editId = null): void
    {
        $user = $this->authorizeUnitHead();

        $this->unitId = $user->business_unit_id;
        $this->unit = BusinessUnit::findOrFail($this->unitId);

        $today = Carbon::today();
        $this->isWeekly = $this->unit->input_frequency === 'weekly';

        if ($editId) {
            $this->loadEditMode($editId);
        } else {
            if ($this->isWeekly) {
                // For weekly units (TPS), default to today as the specific entry date,
                // while endDate marks the end of the current week period.
                $this->transactionDate = $today->format('Y-m-d');
                $this->endDate = $today->copy()->endOfWeek()->format('Y-m-d');
            } else {
                $this->transactionDate = $today->format('Y-m-d');
            }

            $this->checkAlreadySubmitted();
            $this->initCategoryInputs();
        }
    }

    /**
     * Load an existing DailyTransaction into edit mode.
     */
    private function loadEditMode(int $editId): void
    {
        $transaction = DailyTransaction::with('items.transactionCategory')
            ->where('business_unit_id', $this->unitId)
            ->findOrFail($editId);

        $this->editId = $editId;
        $this->isEditing = true;
        $this->transactionDate = $transaction->transaction_date->format('Y-m-d');
        $this->endDate = $transaction->end_date?->format('Y-m-d');

        // Build a lookup of existing detail values keyed by category_id
        $existingDetails = $transaction->items->keyBy('transaction_category_id');

        $this->initCategoryInputs();

        // Overlay existing values onto the initialised inputs
        foreach ($existingDetails as $categoryId => $detail) {
            if (! isset($this->inputs[$categoryId])) {
                continue;
            }

            $type = $this->categoryList->get($categoryId)?->type;

            if ($type === null) {
                continue;
            }

            if ($type->usesQuantity()) {
                $this->inputs[$categoryId]['quantity'] = $detail->quantity ?? '';
            } elseif ($type === CategoryType::Flat) {
                $this->inputs[$categoryId]['active'] = $detail->subtotal > 0;
            } elseif ($type === CategoryType::Custom) {
                $this->inputs[$categoryId]['amount'] = $detail->subtotal > 0 ? (string) (int) $detail->subtotal : '';
            }
        }

        $this->recalculateSubtotals();
    }

    public function updatedTransactionDate(): void
    {
        $this->resetErrorBag('transactionDate');

        if ($this->isWeekly) {
            // For weekly units (TPS), the user picks a specific day within the week.
            // Keep their chosen date and derive endDate as the end of that week.
            $date = SafeDates::day($this->transactionDate);
            $this->endDate = $date->copy()->endOfWeek()->format('Y-m-d');
        }

        if (! $this->isEditing) {
            $this->checkAlreadySubmitted();
        }

        // Recalculate all subtotals since prices may differ on the new date
        $this->recalculateSubtotals();
    }

    public function updatedInputs(): void
    {
        $this->recalculateSubtotals();
    }

    private function checkAlreadySubmitted(): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->transactionDate)) {
            $this->alreadySubmitted = false;

            return;
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $this->transactionDate);
        } catch (\Throwable) {
            $parsed = null;
        }

        if (! $parsed || ! $parsed->isValid() || $parsed->format('Y-m-d') !== $this->transactionDate) {
            $this->alreadySubmitted = false;

            return;
        }

        $this->alreadySubmitted = DailyTransaction::where('business_unit_id', $this->unitId)
            ->whereDate('transaction_date', $parsed->format('Y-m-d'))
            ->exists();
    }

    /**
     * @return EloquentCollection<int, TransactionCategory>
     */
    #[Computed]
    public function categoryList(): EloquentCollection
    {
        return TransactionCategory::where('business_unit_id', $this->unitId)
            ->where('direction', TransactionType::Income)
            ->get()
            ->keyBy('id');
    }

    private function initCategoryInputs(): void
    {
        $this->inputs = [];
        $currentYear = SafeDates::day($this->transactionDate)->year;

        foreach ($this->categoryList as $category) {
            // Special rule for yearly categories: hide when already submitted this year,
            // except while editing (show every category from the original data).
            if (! $this->isEditing && $category->type === CategoryType::Yearly) {
                // Check whether it was already submitted in the current year
                $yearlyExists = TransactionItem::where('transaction_category_id', $category->id)
                    ->whereHas('dailyTransaction', function ($query) use ($currentYear): void {
                        $query->whereYear('transaction_date', $currentYear);
                    })->exists();

                if ($yearlyExists) {
                    continue; // Hide when already submitted this year
                }
            }

            $this->inputs[$category->id] = [
                'type' => $category->type->value,
                'quantity' => '',
                'amount' => '',
                'active' => false,
                'subtotal' => 0,
            ];
        }
    }

    private function recalculateSubtotals(): void
    {
        $total = 0;
        $date = SafeDates::day($this->transactionDate);

        foreach ($this->inputs as $id => $input) {
            $category = $this->categoryList->get($id);
            if (! $category) {
                continue;
            }

            $subtotal = 0;

            if ($category->type->usesQuantity()) {
                $quantity = (int) ($input['quantity'] ?: 0);
                if ($quantity > 0) {
                    $unitPrice = $category->priceAt($date);
                    $subtotal = $quantity * $unitPrice;
                }
            } elseif ($category->type === CategoryType::Flat) {
                if ($input['active']) {
                    $subtotal = $category->priceAt($date);
                }
            } elseif ($category->type === CategoryType::Custom) {
                $subtotal = Rupiah::parse($input['amount'] ?? null);
            }

            $this->inputs[$id]['subtotal'] = $subtotal;
            $total += $subtotal;
        }

        $this->totalIncome = $total;
    }

    public function submit(): void
    {
        $validCategoryIds = $this->categoryList->keys()->map(fn (int|string $id): int => (int) $id)->all();

        // Base validation
        $this->validate([
            'transactionDate' => ['required', 'date', 'date_format:Y-m-d', 'before_or_equal:today'],
            'totalIncome' => 'required|numeric|min:0|max:999999999999',
        ], [
            'transactionDate.required' => 'Tanggal transaksi wajib diisi.',
            'transactionDate.date' => 'Format tanggal transaksi tidak valid.',
            'transactionDate.date_format' => 'Format tanggal transaksi tidak valid.',
            'transactionDate.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
        ]);

        foreach ($this->inputs as $categoryId => $input) {
            if (! in_array((int) $categoryId, $validCategoryIds, true)) {
                unset($this->inputs[$categoryId]);

                continue;
            }

            $category = $this->categoryList->get($categoryId);
            if (! $category) {
                continue;
            }

            $quantity = $input['quantity'] ?? '';
            $rawAmount = $input['amount'] ?? '';
            $amount = '';

            if ($rawAmount !== '') {
                $trimmedAmount = trim((string) $rawAmount);
                if (str_starts_with($trimmedAmount, '-') || ! preg_match('/\d/', $trimmedAmount)) {
                    $this->addError("inputs.{$categoryId}.amount", 'Nominal tidak valid.');
                    $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Nominal tidak valid.');

                    return;
                }

                $amount = Rupiah::parse($trimmedAmount);
                $this->inputs[$categoryId]['amount'] = $amount;
            }

            if (! $category->type->usesQuantity() && $quantity !== '') {
                $this->addError("inputs.{$categoryId}.quantity", 'Kuantitas tidak valid.');
                $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Kuantitas tidak valid.');

                return;
            }

            if ($category->type !== CategoryType::Custom && $amount !== '') {
                $this->addError("inputs.{$categoryId}.amount", 'Nominal tidak valid.');
                $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Nominal tidak valid.');

                return;
            }

            if ($quantity !== '' && (! is_numeric($quantity) || (int) $quantity < 0 || (int) $quantity > 1000000)) {
                $this->addError("inputs.{$categoryId}.quantity", 'Kuantitas tidak valid.');
                $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Kuantitas tidak valid.');

                return;
            }

            if ($amount !== '' && ($amount < 0 || $amount > 999999999999)) {
                $this->addError("inputs.{$categoryId}.amount", 'Nominal tidak valid.');
                $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Nominal tidak valid.');

                return;
            }
        }

        $this->recalculateSubtotals();

        if ($this->totalIncome <= 0) {
            $this->addError('totalIncome', 'Total pemasukan tidak boleh nol. Silakan isi minimal satu transaksi.');
            $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Total pemasukan tidak boleh nol.');

            return;
        }

        $date = SafeDates::day($this->transactionDate);
        $this->endDate = $this->isWeekly ? $date->copy()->endOfWeek()->format('Y-m-d') : null;

        if (! $this->isEditing) {
            $this->checkAlreadySubmitted();
            if ($this->alreadySubmitted) {
                $this->showDuplicateError = true;
                $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Transaksi untuk tanggal ini sudah pernah disimpan.');

                return;
            }
        }

        if ($this->isEditing && $this->editId) {
            $this->executeUpdate();

            return;
        }

        $this->executeCreate();
    }

    private function executeCreate(): void
    {
        $date = SafeDates::day($this->transactionDate);
        $unit = $this->unit ?? BusinessUnit::findOrFail($this->unitId);
        $prefix = 'D'.strtoupper($unit->code);

        try {
            VoucherNumber::withScopeLocks([[$prefix, $date->format('Y-m'), $this->unitId]], function () use ($date): void {
                DB::transaction(function () use ($date): void {
                    $transaction = DailyTransaction::create([
                        'business_unit_id' => $this->unitId,
                        'user_id' => Auth::id(),
                        'transaction_date' => $date->format('Y-m-d'),
                        'end_date' => $this->endDate,
                        'total_income' => $this->totalIncome,
                    ]);

                    foreach ($this->inputs as $id => $input) {
                        $subtotal = $input['subtotal'];
                        if ($subtotal > 0) {
                            $category = $this->categoryList->get($id);
                            if (! $category) {
                                continue;
                            }

                            $unitPrice = 0;
                            $quantity = null;

                            if ($category->type->usesQuantity()) {
                                $quantity = (int) $input['quantity'];
                                $unitPrice = $category->priceAt($date);
                            } elseif ($category->type === CategoryType::Flat) {
                                $unitPrice = $category->priceAt($date);
                            }

                            TransactionItem::create([
                                'daily_transaction_id' => $transaction->id,
                                'transaction_category_id' => $id,
                                'quantity' => $quantity,
                                'unit_price' => $unitPrice,
                                'subtotal' => $subtotal,
                            ]);
                        }
                    }

                    $this->createJournalEntries($transaction, $date);
                });
            });

            $this->flashToast('success', 'Berhasil', 'Transaksi berhasil disimpan!');
            $this->redirect(route('unit.record-transaction'));

        } catch (QueryException $e) {
            report($e);
            $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Transaksi untuk tanggal ini sudah pernah disimpan.');
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('toast', icon: 'error', title: 'Gagal menyimpan', text: 'Terjadi kesalahan saat menyimpan transaksi.');
        }
    }

    private function executeUpdate(): void
    {
        $existingTransaction = DailyTransaction::where('business_unit_id', $this->unitId)
            ->find($this->editId);

        if (! $existingTransaction) {
            $this->dispatch('toast', icon: 'error', title: 'Gagal memperbarui', text: 'Terjadi kesalahan saat memperbarui transaksi.');

            return;
        }

        $date = SafeDates::day($this->transactionDate);
        $duplicateExists = DailyTransaction::where('business_unit_id', $this->unitId)
            ->whereDate('transaction_date', $date->format('Y-m-d'))
            ->where('id', '!=', $existingTransaction->id)
            ->exists();

        if ($duplicateExists) {
            $this->addError('transactionDate', 'Transaksi untuk tanggal ini sudah pernah disimpan.');
            $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Transaksi untuk tanggal ini sudah pernah disimpan.');

            return;
        }

        $unit = $this->unit ?? BusinessUnit::findOrFail($this->unitId);
        $prefix = 'D'.strtoupper($unit->code);
        $oldMonth = $existingTransaction->transaction_date->format('Y-m');
        $newMonth = $date->format('Y-m');
        $scopes = [[$prefix, $oldMonth, $this->unitId]];
        if ($newMonth !== $oldMonth) {
            $scopes[] = [$prefix, $newMonth, $this->unitId];
        }

        try {
            VoucherNumber::withScopeLocks($scopes, function () use ($date, $prefix, $newMonth): void {
                DB::transaction(function () use ($date, $prefix, $newMonth): void {
                    $transaction = DailyTransaction::where('business_unit_id', $this->unitId)
                        ->lockForUpdate()
                        ->findOrFail($this->editId);

                    $oldMonth = $transaction->transaction_date->format('Y-m');

                    // Update header
                    $transaction->update([
                        'transaction_date' => $date->format('Y-m-d'),
                        'end_date' => $this->endDate,
                        'total_income' => $this->totalIncome,
                        'user_id' => Auth::id(),
                    ]);

                    // Delete old details and regenerate
                    $transaction->items()->delete();

                    foreach ($this->inputs as $id => $input) {
                        $subtotal = $input['subtotal'];
                        if ($subtotal > 0) {
                            $category = $this->categoryList->get($id);
                            if (! $category) {
                                continue;
                            }

                            $unitPrice = 0;
                            $quantity = null;

                            if ($category->type->usesQuantity()) {
                                $quantity = (int) $input['quantity'];
                                $unitPrice = $category->priceAt($date);
                            } elseif ($category->type === CategoryType::Flat) {
                                $unitPrice = $category->priceAt($date);
                            }

                            TransactionItem::create([
                                'daily_transaction_id' => $transaction->id,
                                'transaction_category_id' => $id,
                                'quantity' => $quantity,
                                'unit_price' => $unitPrice,
                                'subtotal' => $subtotal,
                            ]);
                        }
                    }

                    // Regenerate income journals only. Expense vouchers (K prefix)
                    // linked to this header must survive an income edit; wiping them
                    // orphans the header expense total from the ledger.
                    JournalEntry::where('daily_transaction_id', $transaction->id)
                        ->where('voucher_number', 'like', 'D%')
                        ->delete();
                    $this->createJournalEntries($transaction, $date);

                    // Regenerating in place frees the edited voucher's old number and
                    // shifts the later ones, leaving a gap (e.g. DBS001, DBS003).
                    // Always renumber the touched scope(s) so 001..N stays contiguous.
                    VoucherNumber::renumberScope($prefix, $newMonth, $this->unitId);
                    if ($newMonth !== $oldMonth) {
                        VoucherNumber::renumberScope($prefix, $oldMonth, $this->unitId);
                    }
                });
            });

            $this->flashToast('success', 'Berhasil', 'Transaksi berhasil diperbarui!');
            $this->redirect(route('history-recap'));

        } catch (QueryException $e) {
            report($e);
            $this->dispatch('toast', icon: 'warning', title: 'Perhatian', text: 'Transaksi untuk tanggal ini sudah pernah disimpan.');
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('toast', icon: 'error', title: 'Gagal memperbarui', text: 'Terjadi kesalahan saat memperbarui transaksi.');
        }
    }

    /**
     * Queue a toast for the page the redirect lands on.
     */
    private function flashToast(string $icon, string $title, string $text): void
    {
        session()->flash('toast', [
            'icon' => $icon,
            'title' => $title,
            'text' => $text,
        ]);
    }

    /**
     * Create JournalEntry entries for a DailyTransaction.
     *
     * @throws \Exception
     */
    private function createJournalEntries(DailyTransaction $transaction, Carbon $date): void
    {
        $cashAccount = Account::where('code', '1-1100')->first();
        if (! $cashAccount) {
            throw new \Exception('Akun Kas (1-1100) tidak ditemukan di sistem. Harap hubungi administrator.');
        }

        $unit = $this->unit ?? BusinessUnit::findOrFail($this->unitId);
        // Prefix: 'D' (Income) + business unit code
        $unitCode = strtoupper($unit->code);
        $numberPrefix = 'D'.$unitCode;
        $formattedDate = $date->format('Y-m-d');

        // Chronological insert-and-shift within the prefix+month+unit scope.
        $voucherNumber = VoucherNumber::next($numberPrefix, $formattedDate, $this->unitId)['number'];
        $journalDescription = 'Pemasukan Harian - '.$unit->name;

        // 1. Record Debit to Cash account
        JournalEntry::create([
            'voucher_number' => $voucherNumber,
            'transaction_date' => $formattedDate,
            'description' => $journalDescription,
            'account_id' => $cashAccount->id,
            'debit' => $this->totalIncome,
            'credit' => 0,
            'daily_transaction_id' => $transaction->id,
            'business_unit_id' => $this->unitId,
        ]);

        // 2. Group Credits per account_id from submitted inputs
        $creditGroups = [];
        foreach ($this->inputs as $id => $input) {
            $subtotal = $input['subtotal'];
            if ($subtotal > 0) {
                $category = $this->categoryList->get($id);
                if (! $category) {
                    continue;
                }

                $accountId = $category->account_id;
                if (! $accountId) {
                    throw new \Exception('Kategori "'.$category->name.'" belum terhubung ke Kode Akun (Chart of Account).');
                }

                if (! isset($creditGroups[$accountId])) {
                    $creditGroups[$accountId] = 0;
                }
                $creditGroups[$accountId] += $subtotal;
            }
        }

        // 3. Record Credit for each corresponding revenue account
        foreach ($creditGroups as $accountId => $creditAmount) {
            JournalEntry::create([
                'voucher_number' => $voucherNumber,
                'transaction_date' => $formattedDate,
                'description' => $journalDescription,
                'account_id' => $accountId,
                'debit' => 0,
                'credit' => $creditAmount,
                'daily_transaction_id' => $transaction->id,
                'business_unit_id' => $this->unitId,
            ]);
        }
    }

    public function render(): View
    {
        return view('livewire.unit-head.record-daily-transaction');
    }
}
