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

test('the revenue recap and the general journal are separate pages', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    $this->get(route('history-recap'))
        ->assertOk()
        ->assertSee('Rekap Pendapatan')
        ->assertDontSee('Cari Transaksi');

    $this->get(route('journal.index'))
        ->assertOk()
        ->assertSee('Jurnal Umum')
        ->assertSee('Cari Transaksi');
});
