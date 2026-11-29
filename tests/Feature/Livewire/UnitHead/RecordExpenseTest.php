<?php

use App\Livewire\UnitHead\RecordExpense;
use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\DailyTransaction;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();

    $this->unit = BusinessUnit::where('code', 'SC')->firstOrFail();
    $this->head = createUserWithRole('kepala_unit', $this->unit);
});

test('unit head records an expense scoped to their own unit', function () {
    $this->actingAs($this->head);
    $expense = Account::where('code', '6-0001')->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Beli ATK')
        ->set('items.0.amount', '75.000')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertDispatched('swal-alert', icon: 'success');

    $entries = JournalEntry::where('business_unit_id', $this->unit->id)
        ->where('voucher_number', 'KSC001')
        ->get();

    expect($entries)->toHaveCount(2)
        ->and($entries->sum('debit'))->toBe(75_000.0)
        ->and($entries->sum('credit'))->toBe(75_000.0);
});

test('users without a unit cannot open the unit expense form', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    Livewire::test(RecordExpense::class)->assertForbidden();
});

test('unit expense date edits within the same month and across months with same description keep unique voucher numbers', function () {
    $this->actingAs($this->head);
    $expense = Account::where('code', '6-0001')->firstOrFail();

    foreach ([
        ['2026-08-05', 'Bayar Listrik', '50.000'],
        ['2026-09-05', 'Bayar Listrik', '60.000'],
        ['2026-09-15', 'Beli BBM', '70.000'],
    ] as [$date, $description, $amount]) {
        Livewire::test(RecordExpense::class)
            ->set('transactionDate', $date)
            ->set('items.0.account_id', $expense->id)
            ->set('items.0.description', $description)
            ->set('items.0.amount', $amount)
            ->call('submit')
            ->assertHasNoErrors();
    }

    $augustDebit = JournalEntry::where('business_unit_id', $this->unit->id)
        ->whereDate('transaction_date', '2026-08-05')
        ->where('debit', '>', 0)
        ->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $augustDebit->id)
        ->set('editDate', '2026-09-10')
        ->call('updateHistory')
        ->assertHasNoErrors();

    $sepFirst = JournalEntry::where('business_unit_id', $this->unit->id)
        ->whereDate('transaction_date', '2026-09-05')
        ->where('debit', '>', 0)
        ->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $sepFirst->id)
        ->set('editDate', '2026-09-20')
        ->call('updateHistory')
        ->assertHasNoErrors();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-12')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'ATK Tambahan')
        ->set('items.0.amount', '25.000')
        ->call('submit')
        ->assertHasNoErrors();

    $vouchers = JournalEntry::where('business_unit_id', $this->unit->id)
        ->where('debit', '>', 0)
        ->orderBy('transaction_date')
        ->orderBy('id')
        ->pluck('voucher_number')
        ->all();

    expect($vouchers)->toBe(['KSC001', 'KSC002', 'KSC003', 'KSC004']);
});

test('unit with alphanumeric code receives unique sequential voucher numbers', function () {
    $alphanumericUnit = BusinessUnit::factory()->create(['code' => 'U1']);
    $head = createUserWithRole('kepala_unit', $alphanumericUnit);
    $expense = Account::where('code', '6-0001')->firstOrFail();

    $this->actingAs($head);

    foreach (['Belanja 1', 'Belanja 2'] as $description) {
        Livewire::test(RecordExpense::class)
            ->set('transactionDate', '2026-09-10')
            ->set('items.0.account_id', $expense->id)
            ->set('items.0.description', $description)
            ->set('items.0.amount', '50.000')
            ->call('submit')
            ->assertHasNoErrors();
    }

    $vouchers = JournalEntry::where('business_unit_id', $alphanumericUnit->id)
        ->where('debit', '>', 0)
        ->orderBy('voucher_number')
        ->pluck('voucher_number')
        ->all();

    expect($vouchers)->toBe(['KU1001', 'KU1002']);
});

test('unit head cannot delete an expense belonging to another business unit', function () {
    $otherUnit = BusinessUnit::where('code', 'SB')->firstOrFail();
    $expense = Account::where('code', '6-0001')->firstOrFail();

    $otherEntry = JournalEntry::factory()->debit(50_000)->for($otherUnit)->create([
        'voucher_number' => 'KSB001',
        'transaction_date' => '2026-09-10',
        'description' => 'Pengeluaran Unit Lain',
        'account_id' => $expense->id,
    ]);

    $this->actingAs($this->head);

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $otherEntry->id)
        ->assertSet('showEditModal', false)
        ->call('deleteHistory', $otherEntry->id);

    expect($otherEntry->fresh())->not->toBeNull();
});

test('editing a unit expense to another date relinks daily transaction totals accurately', function () {
    $this->actingAs($this->head);
    $expense = Account::where('code', '6-0001')->firstOrFail();

    $dayOne = DailyTransaction::factory()->create([
        'business_unit_id' => $this->unit->id,
        'user_id' => $this->head->id,
        'transaction_date' => '2026-09-05',
        'total_income' => 500_000,
        'total_expense' => 0,
    ]);

    $dayTwo = DailyTransaction::factory()->create([
        'business_unit_id' => $this->unit->id,
        'user_id' => $this->head->id,
        'transaction_date' => '2026-09-10',
        'total_income' => 600_000,
        'total_expense' => 0,
    ]);

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-05')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Biaya Kebersihan')
        ->set('items.0.amount', '80.000')
        ->call('submit')
        ->assertHasNoErrors();

    expect($dayOne->fresh()->total_expense)->toBe(80_000.0)
        ->and($dayTwo->fresh()->total_expense)->toBe(0.0);

    $debitRow = JournalEntry::where('business_unit_id', $this->unit->id)
        ->where('debit', '>', 0)
        ->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $debitRow->id)
        ->set('editDate', '2026-09-10')
        ->set('editAmount', '95.000')
        ->call('updateHistory')
        ->assertHasNoErrors();

    expect($dayOne->fresh()->total_expense)->toBe(0.0)
        ->and($dayTwo->fresh()->total_expense)->toBe(95_000.0)
        ->and($debitRow->fresh()->daily_transaction_id)->toBe($dayTwo->id);
});

test('unit expense descriptions are trimmed before saving', function () {
    $this->actingAs($this->head);
    $expense = Account::where('code', '6-0001')->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', '   Beli ATK   ')
        ->set('items.0.amount', '75.000')
        ->call('submit')
        ->assertHasNoErrors();

    $descriptions = JournalEntry::where('business_unit_id', $this->unit->id)
        ->where('voucher_number', 'KSC001')
        ->pluck('description')
        ->unique()
        ->all();

    expect($descriptions)->toBe(['Beli ATK']);
});

test('unit expense rejects non ISO dates on create and edit', function () {
    $this->actingAs($this->head);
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

    $debitEntry = JournalEntry::where('business_unit_id', $this->unit->id)
        ->where('debit', '>', 0)
        ->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $debitEntry->id)
        ->set('editDate', '2026/09/10')
        ->call('updateHistory')
        ->assertHasErrors(['editDate' => 'date_format']);
});

test('unit expense creation and editing reject future dates while accepting today', function () {
    $this->actingAs($this->head);
    $expense = Account::where('code', '6-0001')->firstOrFail();
    $today = Carbon::today()->format('Y-m-d');
    $tomorrow = Carbon::today()->addDay()->format('Y-m-d');

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', $tomorrow)
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Belanja Unit Besok')
        ->set('items.0.amount', '40.000')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'before_or_equal']);

    expect(JournalEntry::count())->toBe(0);

    Livewire::test(RecordExpense::class)
        ->set('transactionDate', $today)
        ->set('items.0.account_id', $expense->id)
        ->set('items.0.description', 'Belanja Unit Hari Ini')
        ->set('items.0.amount', '45.000')
        ->call('submit')
        ->assertHasNoErrors();

    $debitEntry = JournalEntry::where('business_unit_id', $this->unit->id)
        ->where('debit', '>', 0)
        ->firstOrFail();

    Livewire::test(RecordExpense::class)
        ->call('editHistory', $debitEntry->id)
        ->set('editDate', $tomorrow)
        ->call('updateHistory')
        ->assertHasErrors(['editDate' => 'before_or_equal']);

    expect($debitEntry->fresh()->transaction_date->format('Y-m-d'))->toBe($today);
});
