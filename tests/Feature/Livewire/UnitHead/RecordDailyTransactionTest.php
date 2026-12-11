<?php

use App\Livewire\UnitHead\RecordDailyTransaction;
use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\CategoryPriceHistory;
use App\Models\DailyTransaction;
use App\Models\TransactionCategory;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();

    $this->unit = BusinessUnit::where('code', 'SC')->firstOrFail();
    $this->head = createUserWithRole('kepala_unit', $this->unit);

    $this->category = TransactionCategory::factory()->for($this->unit)->create([
        'name' => 'Tiket Masuk',
    ]);

    CategoryPriceHistory::factory()->for($this->category)->create([
        'price' => 10_000,
        'effective_from' => '2026-01-01',
    ]);
});

test('unit heads can submit a daily income transaction', function () {
    $this->actingAs($this->head);

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', '2026-09-10')
        ->set("inputs.{$this->category->id}.quantity", '3')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('unit.record-transaction'));

    expect(session('toast'))->toBe([
        'icon' => 'success',
        'title' => 'Berhasil',
        'text' => 'Transaksi berhasil disimpan!',
    ]);

    $transaction = DailyTransaction::where('business_unit_id', $this->unit->id)
        ->whereDate('transaction_date', '2026-09-10')
        ->firstOrFail();

    expect((float) $transaction->total_income)->toBe(30_000.0)
        ->and(TransactionItem::where('daily_transaction_id', $transaction->id)->value('subtotal'))
        ->toEqual(30_000);
});

test('a date can only be submitted once', function () {
    $this->actingAs($this->head);

    DailyTransaction::factory()->for($this->unit)->create([
        'transaction_date' => '2026-09-10',
    ]);

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', '2026-09-10')
        ->set("inputs.{$this->category->id}.quantity", '3')
        ->call('submit')
        ->assertSet('showDuplicateError', true);

    expect(DailyTransaction::where('business_unit_id', $this->unit->id)->count())->toBe(1);
});

test('a submission with no income is rejected', function () {
    $this->actingAs($this->head);

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', '2026-09-10')
        ->call('submit')
        ->assertHasErrors('totalIncome');

    expect(DailyTransaction::count())->toBe(0);
});

test('non unit heads cannot open the transaction form', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    Livewire::test(RecordDailyTransaction::class)->assertForbidden();
});

test('daily transaction creation and editing reject future dates while accepting today', function () {
    $this->actingAs($this->head);
    $today = Carbon::today()->format('Y-m-d');
    $tomorrow = Carbon::today()->addDay()->format('Y-m-d');

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', $tomorrow)
        ->set("inputs.{$this->category->id}.quantity", '2')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'before_or_equal']);

    expect(DailyTransaction::count())->toBe(0);

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', $today)
        ->set("inputs.{$this->category->id}.quantity", '2')
        ->call('submit')
        ->assertHasNoErrors();

    $transaction = DailyTransaction::where('business_unit_id', $this->unit->id)
        ->whereDate('transaction_date', $today)
        ->firstOrFail();

    Livewire::test(RecordDailyTransaction::class, ['editId' => $transaction->id])
        ->set('transactionDate', $tomorrow)
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'before_or_equal']);

    expect($transaction->fresh()->transaction_date->format('Y-m-d'))->toBe($today);
});

test('daily transaction rejects non ISO date input', function () {
    $this->actingAs($this->head);

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', '10-09-2026')
        ->set("inputs.{$this->category->id}.quantity", '1')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'date_format']);

    expect(DailyTransaction::count())->toBe(0);
});

test('weekly units derive end date from the chosen day instead of client input', function () {
    $weeklyUnit = BusinessUnit::where('code', 'TPS')->firstOrFail();
    $head = createUserWithRole('kepala_unit', $weeklyUnit);
    $category = TransactionCategory::factory()->for($weeklyUnit)->create([
        'name' => 'Tiket Masuk',
        'account_id' => Account::where('code', '4-2000')->firstOrFail()->id,
    ]);
    CategoryPriceHistory::factory()->for($category)->create([
        'price' => 10_000,
        'effective_from' => '2026-01-01',
    ]);

    $this->actingAs($head);

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', '2026-09-10')
        ->set("inputs.{$category->id}.quantity", '1')
        ->call('submit')
        ->assertHasNoErrors();

    $transaction = DailyTransaction::where('business_unit_id', $weeklyUnit->id)->firstOrFail();

    expect($transaction->transaction_date->format('Y-m-d'))->toBe('2026-09-10')
        ->and($transaction->end_date->format('Y-m-d'))->toBe('2026-09-13');
});

test('unit heads without an assigned unit cannot open the daily transaction form', function () {
    $this->actingAs(createUserWithRole('kepala_unit'));

    Livewire::test(RecordDailyTransaction::class)->assertForbidden();
});

test('daily transaction safely handles cleared or invalid dates without crashing', function () {
    $this->actingAs($this->head);

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', '')
        ->set("inputs.{$this->category->id}.quantity", '1')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'required'])
        ->assertSee('Tanggal transaksi wajib diisi.');

    Livewire::test(RecordDailyTransaction::class)
        ->set('transactionDate', 'not-a-date')
        ->set("inputs.{$this->category->id}.quantity", '1')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'date'])
        ->assertSee('Format tanggal transaksi tidak valid.');
});
