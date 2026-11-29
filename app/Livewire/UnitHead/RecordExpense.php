<?php

namespace App\Livewire\UnitHead;

use App\Livewire\Expenses\BaseRecordExpense;
use App\Models\BusinessUnit;
use App\Models\DailyTransaction;
use App\Support\SafeDates;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts.app')]
#[Title('Catat Pengeluaran')]
class RecordExpense extends BaseRecordExpense
{
    protected function authorizeAccess(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->hasRole('kepala_unit') || ! $user->business_unit_id) {
            abort(403, 'Akses ditolak. Anda bukan kepala unit yang valid.');
        }

        if ($this->unitId !== null && $this->unitId !== $user->business_unit_id) {
            abort(403, 'Akses ditolak.');
        }
    }

    protected function initializeScope(): void
    {
        $this->unitId = Auth::user()->business_unit_id;
        $this->unit = BusinessUnit::findOrFail($this->unitId);
    }

    protected function voucherPrefix(): string
    {
        $unitCode = $this->unit->code ?? BusinessUnit::whereKey($this->unitId)->value('code') ?? 'XX';

        return 'K'.strtoupper($unitCode);
    }

    /**
     * @return view-string
     */
    protected function viewName(): string
    {
        return 'livewire.unit-head.record-expense';
    }

    protected function resolveDailyTransactionId(string $transactionDate): ?int
    {
        $nextDay = SafeDates::day($transactionDate)->addDay()->format('Y-m-d');

        $id = DailyTransaction::query()
            ->where('business_unit_id', $this->unitId)
            ->where('transaction_date', '>=', $transactionDate)
            ->where('transaction_date', '<', $nextDay)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    protected function afterExpenseCreated(?int $dailyTransactionId, float $totalAmount): void
    {
        if ($dailyTransactionId !== null && $totalAmount > 0) {
            DailyTransaction::whereKey($dailyTransactionId)->increment('total_expense', $totalAmount);
        }
    }

    protected function afterExpenseUpdated(?int $oldDailyTransactionId, ?int $newDailyTransactionId, float $oldAmount, float $newAmount): void
    {
        if ($oldDailyTransactionId === $newDailyTransactionId) {
            $delta = $newAmount - $oldAmount;
            if ($oldDailyTransactionId !== null && $delta !== 0.0) {
                DailyTransaction::whereKey($oldDailyTransactionId)->increment('total_expense', $delta);
            }

            return;
        }

        if ($oldDailyTransactionId !== null && $oldAmount > 0) {
            DailyTransaction::whereKey($oldDailyTransactionId)->decrement('total_expense', $oldAmount);
        }

        if ($newDailyTransactionId !== null && $newAmount > 0) {
            DailyTransaction::whereKey($newDailyTransactionId)->increment('total_expense', $newAmount);
        }
    }

    protected function afterExpenseDeleted(?int $dailyTransactionId, float $deletedAmount): void
    {
        if ($dailyTransactionId !== null && $deletedAmount > 0) {
            DailyTransaction::whereKey($dailyTransactionId)->decrement('total_expense', $deletedAmount);
        }
    }
}
