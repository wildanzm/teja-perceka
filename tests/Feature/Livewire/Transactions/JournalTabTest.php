<?php

use App\Livewire\Transactions\JournalTab;
use App\Livewire\Transactions\RevenueTab;
use App\Models\BusinessUnit;
use App\Models\JournalEntry;
use Livewire\Livewire;

beforeEach(function () {
    seedCoreBumdesData();
    $this->accounts = createCoreAccounts();
});

test('unit heads without an assigned unit cannot resolve report scopes', function () {
    $this->actingAs(createUserWithRole('kepala_unit'));

    Livewire::test(JournalTab::class)->assertForbidden();
    Livewire::test(RevenueTab::class)->assertForbidden();
});

test('unit heads only see journals belonging to their own unit', function () {
    $own = BusinessUnit::where('code', 'SC')->firstOrFail();
    $other = BusinessUnit::where('code', 'SB')->firstOrFail();

    JournalEntry::factory()->debit(10_000)->for($own)->create([
        'voucher_number' => 'KSC001',
        'transaction_date' => '2026-09-10',
        'account_id' => $this->accounts['expense']->id,
    ]);
    JournalEntry::factory()->debit(20_000)->for($other)->create([
        'voucher_number' => 'KSB001',
        'transaction_date' => '2026-09-10',
        'account_id' => $this->accounts['expense']->id,
    ]);

    $this->actingAs(createUserWithRole('kepala_unit', $own));

    $vouchers = Livewire::test(JournalTab::class, [
        'unitId' => $own->id,
        'mode' => 'monthly',
        'month' => '2026-09',
    ])->get('transactions')['groups']
        ->flatten()
        ->pluck('voucher_number')
        ->unique()
        ->values()
        ->all();

    expect($vouchers)->toBe(['KSC001']);
});

test('search filters journals by account code', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    JournalEntry::factory()->debit(10_000)->create([
        'voucher_number' => 'KBM001',
        'transaction_date' => '2026-09-10',
        'account_id' => $this->accounts['expense']->id,
    ]);
    JournalEntry::factory()->debit(20_000)->create([
        'voucher_number' => 'KBM002',
        'transaction_date' => '2026-09-11',
        'account_id' => $this->accounts['hpp']->id,
    ]);

    $vouchers = Livewire::test(JournalTab::class, [
        'mode' => 'monthly',
        'month' => '2026-09',
        'search' => $this->accounts['hpp']->code,
    ])->get('transactions')['groups']
        ->flatten()
        ->pluck('voucher_number')
        ->unique()
        ->values()
        ->all();

    expect($vouchers)->toBe(['KBM002']);
});

test('deleting a voucher renumbers the remaining journals in the month', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    JournalEntry::factory()->debit(10_000)->create([
        'voucher_number' => 'KBM001',
        'transaction_date' => '2026-09-10',
        'account_id' => $this->accounts['expense']->id,
    ]);
    JournalEntry::factory()->debit(10_000)->create([
        'voucher_number' => 'KBM002',
        'transaction_date' => '2026-09-15',
        'account_id' => $this->accounts['expense']->id,
    ]);

    $first = JournalEntry::where('voucher_number', 'KBM001')->firstOrFail();

    Livewire::test(JournalTab::class, ['mode' => 'monthly', 'month' => '2026-09'])
        ->call('confirmDelete', $first->id)
        ->call('executeDelete')
        ->assertSet('showDeleteModal', false);

    expect(JournalEntry::where('voucher_number', 'KBM001')->count())->toBe(1)
        ->and(JournalEntry::where('voucher_number', 'KBM002')->count())->toBe(0);
});

test('read-only roles cannot delete journals', function () {
    $this->actingAs(createUserWithRole('pengawas'));

    $entry = JournalEntry::factory()->debit(10_000)->create([
        'voucher_number' => 'KBM001',
        'transaction_date' => '2026-09-10',
        'account_id' => $this->accounts['expense']->id,
    ]);

    Livewire::test(JournalTab::class, ['mode' => 'monthly', 'month' => '2026-09'])
        ->call('confirmDelete', $entry->id)
        ->call('executeDelete')
        ->assertForbidden();

    expect($entry->fresh())->not->toBeNull();
});

test('read-only roles cannot export journal pdf', function (string $role) {
    $this->actingAs(createUserWithRole($role));

    Livewire::test(JournalTab::class, ['mode' => 'monthly', 'month' => '2026-09'])
        ->assertSet('canExportPdf', false)
        ->assertDontSee(route('history-recap.journal-preview', absolute: false));
})->with(['pengawas', 'kepala_desa']);

test('operational roles can export journal pdf in reporting modes', function (string $role) {
    $unit = $role === 'kepala_unit' ? BusinessUnit::where('code', 'SC')->firstOrFail() : null;
    $this->actingAs(createUserWithRole($role, $unit));

    Livewire::test(JournalTab::class, [
        'unitId' => $unit?->id,
        'mode' => 'monthly',
        'month' => '2026-09',
    ])->assertSet('canExportPdf', true);
})->with(['bendahara', 'kepala_unit']);

test('an unknown mode is normalized without mutating the reactive prop', function () {
    $this->actingAs(createUserWithRole('bendahara'));

    // The props are #[Reactive], so writing to them from this component throws
    // "Cannot mutate reactive prop" and locks the parent's filter card up.
    Livewire::test(JournalTab::class, [
        'unitId' => 'bumdes',
        'mode' => 'bogus',
        'month' => '2026-09',
    ])
        ->assertOk()
        ->assertSet('mode', 'bogus');
});

test('a unit head stays scoped to their own unit without mutating the reactive prop', function () {
    $unit = BusinessUnit::where('code', 'TPS')->firstOrFail();

    $this->actingAs(createUserWithRole('kepala_unit', $unit));

    Livewire::test(JournalTab::class, [
        'unitId' => 'all',
        'mode' => 'monthly',
        'month' => '2026-09',
    ])
        ->assertOk()
        ->assertSet('unitId', 'all');
});
