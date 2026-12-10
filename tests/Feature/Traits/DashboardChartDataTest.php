<?php

use App\Models\BusinessUnit;
use App\Models\JournalEntry;
use App\Traits\DashboardChartData;
use Illuminate\Support\Carbon;

test('dashboard chart data normalizes periods and calculates ledger totals', function () {
    Carbon::setTestNow('2026-05-15 12:00:00');

    $accounts = createCoreAccounts();
    $unit = BusinessUnit::factory()->create();

    JournalEntry::factory()->credit(120_000)->for($unit)->create([
        'voucher_number' => 'DXX001',
        'transaction_date' => '2026-05-15',
        'description' => 'Pendapatan',
        'account_id' => $accounts['revenue']->id,
    ]);
    JournalEntry::factory()->debit(45_000)->for($unit)->create([
        'voucher_number' => 'KXX001',
        'transaction_date' => '2026-05-15',
        'description' => 'Beban',
        'account_id' => $accounts['expense']->id,
    ]);

    $harness = new class
    {
        use DashboardChartData;

        public function dispatch(string $event, mixed ...$params): void {}

        public function data(string $period, ?int $unitId): array
        {
            return $this->dashboardViewData($period, $unitId);
        }
    };

    expect($harness->data('invalid', $unit->id))->toMatchArray([
        'period' => 'bulanan',
        'income' => 120_000.0,
        'expenses' => 45_000.0,
        'netIncome' => 75_000.0,
    ]);
});

test('dashboard period pickers resolve the requested week, month, semester, and year', function () {
    Carbon::setTestNow('2026-05-15 12:00:00');

    $harness = new class
    {
        use DashboardChartData;

        public function dispatch(string $event, mixed ...$params): void {}

        public function range(string $period): array
        {
            return $this->dashboardPeriodRange($period);
        }
    };

    $harness->periodDate = '2026-03-04';
    expect($harness->range('mingguan')['start']->format('Y-m-d'))->toBe('2026-03-02')
        ->and($harness->range('mingguan')['end']->format('Y-m-d'))->toBe('2026-03-08');

    $harness->periodMonth = '2026-02';
    expect($harness->range('bulanan')['start']->format('Y-m-d'))->toBe('2026-02-01')
        ->and($harness->range('bulanan')['end']->format('Y-m-d'))->toBe('2026-02-28');

    $harness->periodSemester = '2';
    $harness->periodSemesterYear = '2025';
    expect($harness->range('semester')['start']->format('Y-m-d'))->toBe('2025-07-01')
        ->and($harness->range('semester')['end']->format('Y-m-d'))->toBe('2025-12-31')
        ->and($harness->range('semester')['label'])->toBe('Semester 2');

    $harness->periodYear = '2024';
    expect($harness->range('tahunan')['start']->format('Y-m-d'))->toBe('2024-01-01')
        ->and($harness->range('tahunan')['end']->format('Y-m-d'))->toBe('2024-12-31');

    Carbon::setTestNow();
});
