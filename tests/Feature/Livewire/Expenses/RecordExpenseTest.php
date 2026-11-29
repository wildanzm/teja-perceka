<?php

use App\Livewire\Expenses\RecordExpense;
use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();
    $this->actingAs(createUserWithRole('bendahara'));
});

test('treasurer records a balanced BUMDes expense journal', function () {
    $expense = Account::where('code', '6-0001')->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Spanduk BUMDes')
        ->set('items.0.amount', '120.000')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertDispatched('swal-alert', icon: 'success');

    $entries = JournalEntry::where('voucher_number', 'KBM001')->get();

    expect($entries)->toHaveCount(2)
        ->and($entries->sum('debit'))->toBe(120_000.0)
        ->and($entries->sum('credit'))->toBe(120_000.0);
});

test('expense submission rejects a zero amount', function () {
    $expense = Account::where('code', '6-0001')->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Spanduk BUMDes')
        ->set('items.0.amount', '0')
        ->call('submit')
        ->assertHasErrors('items.0.amount');

    expect(JournalEntry::count())->toBe(0);
});

test('editing an expense date within the same month renumbers chronologically so later inserts never collide', function () {
    $expense = Account::where('code', '6-0001')->firstOrFail();

    foreach ([
        ['2026-09-05', 'Item A', '10.000'],
        ['2026-09-10', 'Item B', '20.000'],
        ['2026-09-15', 'Item C', '30.000'],
    ] as [$date, $description, $amount]) {
        Livewire::test(RecordExpense::class)
            ->set('transactionDate', $date)
            ->set('items.0.account_id', $expense->id)
            ->set('items.0.description', $description)
            ->set('items.0.amount', $amount)
            ->call('submit')
            ->assertHasNoErrors();
    }

    $itemA = JournalEntry::where('description', 'Item A')->where('debit', '>', 0)->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $itemA->id)
        ->set('editDate', '2026-09-20')
        ->call('updateHistory')
        ->assertHasNoErrors();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-12')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Item D')
        ->set('items.0.amount', '40.000')
        ->call('submit')
        ->assertHasNoErrors();

    $debits = JournalEntry::where('debit', '>', 0)
        ->orderBy('transaction_date')
        ->orderBy('id')
        ->get(['voucher_number', 'description']);

    expect($debits->pluck('voucher_number')->all())->toBe(['KBM001', 'KBM002', 'KBM003', 'KBM004'])
        ->and($debits->pluck('description')->all())->toBe(['Item B', 'Item D', 'Item C', 'Item A']);
});

test('moving an expense across months with an identical description never merges voucher numbers', function () {
    $expense = Account::where('code', '6-0001')->firstOrFail();

    foreach (['2026-08-05', '2026-09-02'] as $date) {
        Livewire::test(RecordExpense::class)
            ->set('transactionDate', $date)
            ->set('items.0.account_id', $expense->id)
            ->set('items.0.description', 'Bayar Listrik')
            ->set('items.0.amount', '100.000')
            ->call('submit')
            ->assertHasNoErrors();
    }

    $augustDebit = JournalEntry::whereDate('transaction_date', '2026-08-05')
        ->where('debit', '>', 0)
        ->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $augustDebit->id)
        ->set('editDate', '2026-09-10')
        ->call('updateHistory')
        ->assertHasNoErrors();

    $septemberDebits = JournalEntry::where('debit', '>', 0)
        ->orderBy('transaction_date')
        ->orderBy('id')
        ->get(['voucher_number', 'transaction_date']);

    expect($septemberDebits)->toHaveCount(2)
        ->and($septemberDebits->pluck('voucher_number')->all())->toBe(['KBM001', 'KBM002']);
});

test('expense submission rejects non-expense accounts', function () {
    $cashAccount = Account::where('code', '1-1100')->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $cashAccount->id)
        ->set('items.0.description', 'Akun tidak valid')
        ->set('items.0.amount', '50.000')
        ->call('submit')
        ->assertHasErrors('items.0.account_id');

    expect(JournalEntry::count())->toBe(0);
});

test('expense component cannot edit or delete income journals', function () {
    $cashAccount = Account::where('code', '1-1100')->firstOrFail();
    $revenueAccount = Account::where('code', '4-2000')->firstOrFail();

    $incomeDebit = JournalEntry::create([
        'voucher_number' => 'DBM001',
        'transaction_date' => '2026-09-10',
        'description' => 'Pendapatan BUMDes',
        'account_id' => $cashAccount->id,
        'debit' => 200_000,
        'credit' => 0,
        'daily_transaction_id' => null,
        'business_unit_id' => null,
    ]);

    JournalEntry::create([
        'voucher_number' => 'DBM001',
        'transaction_date' => '2026-09-10',
        'description' => 'Pendapatan BUMDes',
        'account_id' => $revenueAccount->id,
        'debit' => 0,
        'credit' => 200_000,
        'daily_transaction_id' => null,
        'business_unit_id' => null,
    ]);

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $incomeDebit->id)
        ->assertSet('showEditModal', false)
        ->call('deleteHistory', $incomeDebit->id);

    expect(JournalEntry::where('voucher_number', 'DBM001')->count())->toBe(2);
});

test('expense descriptions are trimmed before saving', function () {
    $expense = Account::where('code', '6-0001')->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', '   Spanduk BUMDes   ')
        ->set('items.0.amount', '120.000')
        ->call('submit')
        ->assertHasNoErrors();

    $descriptions = JournalEntry::where('voucher_number', 'KBM001')->pluck('description')->unique()->all();

    expect($descriptions)->toBe(['Spanduk BUMDes']);
});

test('expense rejects non ISO dates on create and edit', function () {
    $expense = Account::where('code', '6-0001')->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '10-09-2026')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Belanja')
        ->set('items.0.amount', '10.000')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'date_format']);

    expect(JournalEntry::count())->toBe(0);

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Belanja')
        ->set('items.0.amount', '10.000')
        ->call('submit')
        ->assertHasNoErrors();

    $debitEntry = JournalEntry::where('debit', '>', 0)->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $debitEntry->id)
        ->set('editDate', '2026/09/10')
        ->call('updateHistory')
        ->assertHasErrors(['editDate' => 'date_format']);
});

test('expense creation and editing reject future dates while accepting today', function () {
    $expense = Account::where('code', '6-0001')->firstOrFail();
    $today = Carbon::today()->format('Y-m-d');
    $tomorrow = Carbon::today()->addDay()->format('Y-m-d');

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', $tomorrow)
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Belanja Besok')
        ->set('items.0.amount', '50.000')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'before_or_equal']);

    expect(JournalEntry::count())->toBe(0);

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', $today)
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Belanja Hari Ini')
        ->set('items.0.amount', '60.000')
        ->call('submit')
        ->assertHasNoErrors();

    $debitEntry = JournalEntry::where('debit', '>', 0)->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $debitEntry->id)
        ->set('editDate', $tomorrow)
        ->call('updateHistory')
        ->assertHasErrors(['editDate' => 'before_or_equal']);

    expect($debitEntry->fresh()->transaction_date->format('Y-m-d'))->toBe($today);
});
