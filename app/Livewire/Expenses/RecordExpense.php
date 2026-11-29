<?php

namespace App\Livewire\Expenses;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts.app')]
#[Title('Catat Pengeluaran')]
class RecordExpense extends BaseRecordExpense
{
    private const ALLOWED_ROLES = ['direktur_bumdes', 'sekretaris', 'bendahara'];

    protected function authorizeAccess(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->hasAnyRole(self::ALLOWED_ROLES)) {
            abort(403, 'Akses ditolak.');
        }
    }

    protected function initializeScope(): void
    {
        $this->unitId = null;
        $this->unit = null;
    }

    protected function voucherPrefix(): string
    {
        return 'KBM';
    }

    /**
     * @return view-string
     */
    protected function viewName(): string
    {
        return 'livewire.expenses.record-expense';
    }
}
