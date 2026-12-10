<?php

use App\Livewire\Revenue\RevenueReport;
use App\Models\BusinessUnit;
use App\Models\DailyTransaction;
use App\Models\TransactionCategory;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();
    $this->actingAs(createUserWithRole('bendahara'));
});

afterEach(function () {
    Carbon::setTestNow();
});

test('selecting a weekly unit switches daily mode to weekly', function () {
    $unit = BusinessUnit::where('code', 'TPS')->firstOrFail();

    Livewire::test(RevenueReport::class)
        ->set('unit_id', $unit->id)
        ->assertSet('mode', 'weekly');
});

test('the period label follows the selected month', function () {
    $label = Livewire::test(RevenueReport::class)
        ->set('mode', 'monthly')
        ->set('month', '2026-09')
        ->get('periodLabel');

    expect($label)->toBe('September 2026');
});

test('weekly period labels show compact date ranges across and within months', function () {
    Carbon::setTestNow('2026-02-03 12:00:00');

    $sameMonth = Livewire::test(RevenueReport::class)
        ->set('mode', 'weekly')
        ->set('week', '2026-01-07')
        ->get('periodLabel');

    $crossMonth = Livewire::test(RevenueReport::class)
        ->set('mode', 'weekly')
        ->set('week', '2026-01-30')
        ->get('periodLabel');

    expect($sameMonth)->toBe('5 - 11 Januari 2026')
        ->and($crossMonth)->toBe('26 Januari - 1 Februari 2026');
});

test('category rows aggregate the selected unit and month', function () {
    $unit = BusinessUnit::where('code', 'SC')->firstOrFail();
    $category = TransactionCategory::factory()->for($unit)->create(['name' => 'Tiket SC']);
    $transaction = DailyTransaction::factory()->for($unit)->create([
        'transaction_date' => '2026-09-10',
    ]);

    TransactionItem::factory()->for($transaction, 'dailyTransaction')->for($category)->create([
        'quantity' => 4,
        'unit_price' => 5_000,
        'subtotal' => 20_000,
    ]);

    $data = Livewire::test(RevenueReport::class)
        ->set('unit_id', $unit->id)
        ->set('mode', 'monthly')
        ->set('month', '2026-09')
        ->get('reportData');

    expect($data['categoryRows'])->toHaveCount(1)
        ->and($data['categoryRows']->first()['totalQuantity'])->toBe(4)
        ->and($data['categoryRows']->first()['subtotal'])->toBe(20_000.0);
});

test('unit heads are locked to their own unit in revenue report', function () {
    $own = BusinessUnit::where('code', 'SC')->firstOrFail();
    $other = BusinessUnit::where('code', 'SB')->firstOrFail();

    $this->actingAs(createUserWithRole('kepala_unit', $own));

    Livewire::test(RevenueReport::class)
        ->assertSet('unit_id', $own->id)
        ->set('unit_id', $other->id)
        ->assertForbidden();
});

test('unit heads without an assigned unit cannot open revenue report', function () {
    $this->actingAs(createUserWithRole('kepala_unit'));

    Livewire::test(RevenueReport::class)
        ->assertForbidden();
});
