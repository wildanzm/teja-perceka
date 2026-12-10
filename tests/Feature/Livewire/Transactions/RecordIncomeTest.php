<?php

use App\Livewire\Transactions\RecordIncome;
use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();
    $this->actingAs(createUserWithRole('bendahara'));
    $this->revenue = Account::where('code', '4-2000')->firstOrFail();
});

test('date filters render localized values and preserve the flatpickr DOM across updates', function () {
    $date = Carbon::today()->subDays(1);
    $month = $date->copy()->startOfMonth();

    $dailyHtml = Livewire::test(RecordIncome::class)
        ->set('filterDate', $date->format('Y-m-d'))
        ->html();

    $monthlyHtml = Livewire::test(RecordIncome::class)
        ->set('filterMode', 'monthly')
        ->set('filterMonth', $month->format('Y-m'))
        ->html();

    expect($dailyHtml)->toContain($date->translatedFormat('d F Y'))
        ->toContain('wire:key="date-field-filter-date" wire:ignore')
        ->not->toContain('wire:ignore class="sr-only"')
        ->and($monthlyHtml)->toContain($month->translatedFormat('F Y'))
        ->toContain('wire:key="date-field-filter-month" wire:ignore')
        ->not->toContain('wire:ignore class="sr-only"');
});

test('treasurer records BUMDes income as a balanced journal', function () {
    Livewire::test(RecordIncome::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $this->revenue->id)
        ->set('items.0.description', 'Pendapatan Tiket')
        ->set('items.0.amount', '150.000')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertDispatched('swal-alert', icon: 'success');

    $entries = JournalEntry::where('voucher_number', 'DBM001')->get();

    expect($entries)->toHaveCount(2)
        ->and($entries->sum('debit'))->toBe(150_000.0)
        ->and($entries->sum('credit'))->toBe(150_000.0);
});

test('the sales-return account cannot be used for income', function () {
    $returnAccount = Account::where('code', '4-4000')->firstOrFail();

    Livewire::test(RecordIncome::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $returnAccount->id)
        ->set('items.0.description', 'Retur')
        ->set('items.0.amount', '10.000')
        ->call('submit')
        ->assertHasErrors('items.0.account_id');

    expect(JournalEntry::count())->toBe(0);
});

test('income descriptions are trimmed before saving', function () {
    Livewire::test(RecordIncome::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $this->revenue->id)
        ->set('items.0.description', '   Pendapatan Tiket   ')
        ->set('items.0.amount', '150.000')
        ->call('submit')
        ->assertHasNoErrors();

    $descriptions = JournalEntry::where('voucher_number', 'DBM001')->pluck('description')->unique()->all();

    expect($descriptions)->toBe(['Pendapatan Tiket']);
});

test('income rejects non ISO dates on create and edit', function () {
    Livewire::test(RecordIncome::class)
        ->set('transactionDate', '10-09-2026')
        ->set('items.0.account_id', $this->revenue->id)
        ->set('items.0.description', 'Pendapatan')
        ->set('items.0.amount', '10.000')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'date_format']);

    expect(JournalEntry::count())->toBe(0);

    Livewire::test(RecordIncome::class)
        ->set('transactionDate', '2026-09-10')
        ->set('items.0.account_id', $this->revenue->id)
        ->set('items.0.description', 'Pendapatan')
        ->set('items.0.amount', '10.000')
        ->call('submit')
        ->assertHasNoErrors();

    $revenueEntry = JournalEntry::where('credit', '>', 0)->firstOrFail();

    Livewire::test(RecordIncome::class)
        ->call('editHistory', $revenueEntry->id)
        ->set('editDate', '2026/09/10')
        ->call('updateHistory')
        ->assertHasErrors(['editDate' => 'date_format']);
});

test('income component ignores expense journals for edit and delete', function () {
    $expense = Account::where('code', '6-0001')->firstOrFail();

    $expenseEntry = JournalEntry::create([
        'voucher_number' => 'KBM001',
        'transaction_date' => '2026-09-10',
        'description' => 'Belanja BUMDes',
        'account_id' => $expense->id,
        'debit' => 50_000,
        'credit' => 0,
        'daily_transaction_id' => null,
        'business_unit_id' => null,
    ]);

    Livewire::test(RecordIncome::class)
        ->call('editHistory', $expenseEntry->id)
        ->assertSet('showEditModal', false)
        ->call('confirmDelete', $expenseEntry->id)
        ->assertSet('showDeleteModal', false);

    expect($expenseEntry->fresh())->not->toBeNull();
});

test('income creation and editing reject future dates while accepting today', function () {
    $today = Carbon::today()->format('Y-m-d');
    $tomorrow = Carbon::today()->addDay()->format('Y-m-d');

    Livewire::test(RecordIncome::class)
        ->set('transactionDate', $tomorrow)
        ->set('items.0.account_id', $this->revenue->id)
        ->set('items.0.description', 'Pendapatan Masa Depan')
        ->set('items.0.amount', '50.000')
        ->call('submit')
        ->assertHasErrors(['transactionDate' => 'before_or_equal']);

    expect(JournalEntry::count())->toBe(0);

    Livewire::test(RecordIncome::class)
        ->set('transactionDate', $today)
        ->set('items.0.account_id', $this->revenue->id)
        ->set('items.0.description', 'Pendapatan Hari Ini')
        ->set('items.0.amount', '75.000')
        ->call('submit')
        ->assertHasNoErrors();

    $revenueEntry = JournalEntry::where('credit', '>', 0)->firstOrFail();

    Livewire::test(RecordIncome::class)
        ->call('editHistory', $revenueEntry->id)
        ->set('editDate', $tomorrow)
        ->call('updateHistory')
        ->assertHasErrors(['editDate' => 'before_or_equal']);

    expect($revenueEntry->fresh()->transaction_date->format('Y-m-d'))->toBe($today);
});

test('income history orders entries naturally by voucher number', function (string $role) {
    $this->actingAs(createUserWithRole($role));

    foreach ([
        ['voucher' => 'DBM1000', 'date' => '2026-09-01'],
        ['voucher' => 'DBM010', 'date' => '2026-09-02'],
        ['voucher' => 'DBM002', 'date' => '2026-09-03'],
        ['voucher' => 'DBM001', 'date' => '2026-09-04'],
    ] as $row) {
        JournalEntry::create([
            'voucher_number' => $row['voucher'],
            'transaction_date' => $row['date'],
            'description' => 'Pendapatan '.$row['voucher'],
            'account_id' => $this->revenue->id,
            'debit' => 0,
            'credit' => 10_000,
            'daily_transaction_id' => null,
            'business_unit_id' => null,
        ]);
    }

    $component = Livewire::test(RecordIncome::class)
        ->set('filterMode', 'monthly')
        ->set('filterMonth', '2026-09');

    expect($component->instance()->history->pluck('voucher_number')->all())
        ->toBe(['DBM001', 'DBM002', 'DBM010', 'DBM1000']);
})->with(['direktur_bumdes', 'sekretaris', 'bendahara']);
