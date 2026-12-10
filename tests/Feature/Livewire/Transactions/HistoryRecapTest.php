<?php

use App\Livewire\Transactions\HistoryRecap;
use App\Models\BusinessUnit;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();
    Carbon::setTestNow('2026-09-15 10:00:00');
});

test('history recap defaults to the current period and the BUMDes scope', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    Livewire::test(HistoryRecap::class)
        ->assertOk()
        ->assertSet('view', 'revenue')
        ->assertSet('unit_id', 'bumdes')
        ->assertSet('month', '2026-09');
});

test('unit heads are pinned to their own unit', function () {
    $unit = BusinessUnit::where('code', 'TPS')->firstOrFail();
    $this->actingAs(createUserWithRole('kepala_unit', $unit));

    Livewire::test(HistoryRecap::class)
        ->assertOk()
        ->assertSet('unit_id', $unit->id);
});

test('unit heads without an assigned unit cannot open recap or journal pages', function () {
    $this->actingAs(createUserWithRole('kepala_unit'));

    $this->get(route('history-recap'))->assertForbidden();
    $this->get(route('journal.index'))->assertForbidden();
});

test('the revenue recap and the general journal are separate pages', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    $this->get(route('history-recap'))
        ->assertOk()
        ->assertSee('Rekap Transaksi')
        ->assertDontSee('Cari Transaksi');

    $this->get(route('journal.index'))
        ->assertOk()
        ->assertSee('Jurnal Umum')
        ->assertSee('Cari Transaksi');
});

test('the period filter can be changed repeatedly on the revenue recap', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    Livewire::test(HistoryRecap::class)
        ->set('mode', 'monthly')
        ->assertOk()
        ->set('month', '2026-08')
        ->assertOk()
        ->set('mode', 'yearly')
        ->assertOk()
        ->set('mode', 'daily')
        ->assertOk()
        ->set('transactionDate', '2026-09-01')
        ->assertOk();
});

test('the period filter can be changed repeatedly on the general journal', function () {
    $unit = BusinessUnit::where('code', 'TPS')->firstOrFail();
    $this->actingAs(createUserWithRole('bendahara'));

    Livewire::test(HistoryRecap::class)
        ->set('view', 'journal')
        ->set('unit_id', (string) $unit->id)
        ->assertOk()
        ->set('mode', 'monthly')
        ->assertOk()
        ->set('month', '2026-08')
        ->assertOk()
        ->set('mode', 'yearly')
        ->assertOk()
        ->set('mode', 'daily')
        ->assertOk()
        ->set('transactionDate', '2026-09-01')
        ->assertOk();
});

test('an unknown period mode from the URL falls back to daily', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    // The mode is URL-writable and is passed to the child tabs as a read-only
    // reactive prop, so it is clamped before it ever reaches them.
    Livewire::test(HistoryRecap::class, ['mode' => 'bogus'])
        ->assertOk()
        ->assertSet('mode', 'daily');

    $this->get(route('journal.index', ['periode' => 'bogus']))
        ->assertOk();
});
