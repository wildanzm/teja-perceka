<?php

use App\Livewire\BumdesDirector\Dashboard as DirectorDashboard;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();
});

test('director dashboard refreshes the recap chart when the period changes', function () {
    $this->actingAs(createUserWithRole('direktur_bumdes'));

    Livewire::test(DirectorDashboard::class)
        ->set('period', 'semester')
        ->assertSet('period', 'semester')
        ->assertDispatched('recap-chart-update');
});

test('director dashboard picks a specific month from the period filter', function () {
    $this->travelTo(Carbon::parse('2026-05-15 12:00:00'));

    $this->actingAs(createUserWithRole('direktur_bumdes'));

    Livewire::test(DirectorDashboard::class)
        ->set('period', 'bulanan')
        ->set('periodMonth', '2026-04')
        ->assertSet('periodMonth', '2026-04')
        ->assertViewHas('filterMonth', '2026-04')
        ->assertViewHas('periodRange', '1 – 30 Apr 2026')
        ->assertSee('April 2026')
        ->assertDispatched('recap-chart-update');
});

test('weekly dashboard shows the whole selected week as a date block', function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));

    $this->actingAs(createUserWithRole('direktur_bumdes'));

    Livewire::test(DirectorDashboard::class)
        ->set('period', 'mingguan')
        ->assertSet('period', 'mingguan')
        ->assertViewHas('filterDate', '2026-12-07')
        ->assertViewHas('periodRange', '7 Des – 13 Des 2026')
        ->assertSee('07 Des 2026 – 13 Des 2026');
});
