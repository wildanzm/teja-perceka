<?php

use App\Models\BusinessUnit;
use App\Models\JournalEntry;
use App\Models\OpeningBalance;
use App\Support\VoucherNumber;

beforeEach(function () {
    $this->accounts = createCoreAccounts();
});

test('voucher prefixes are extracted only from standard values', function () {
    expect(VoucherNumber::prefixOf('DSB003'))->toBe('DSB')
        ->and(VoucherNumber::prefixOf('ADJ-001'))->toBeNull();
});

test('voucher batches reject non-positive counts', function () {
    expect(fn () => VoucherNumber::nextBatch('KBM', '2026-09-10', 0))
        ->toThrow(InvalidArgumentException::class, 'Batch voucher minimal 1.');
});

test('voucher insertion shifts later entries in chronological order', function () {
    $unit = BusinessUnit::factory()->create();

    $first = VoucherNumber::next('DSB', '2026-09-10', $unit->id);

    JournalEntry::factory()->debit(10_000)->for($unit)->create([
        'voucher_number' => $first['number'],
        'transaction_date' => '2026-09-10',
        'description' => 'Pemasukan',
        'account_id' => $this->accounts['cash']->id,
    ]);

    expect(VoucherNumber::next('DSB', '2026-09-05', $unit->id)['number'])->toBe('DSB001')
        ->and(JournalEntry::where('description', 'Pemasukan')->value('voucher_number'))->toBe('DSB002');
});

test('dbm batches reserve the opening balance voucher', function () {
    OpeningBalance::create(['period' => '2026-08', 'amount' => 500_000]);

    expect(VoucherNumber::nextBatch('DBM', '2026-09-05', 2))->toBe(['DBM002', 'DBM003']);
});

test('voucher batches reject a number shared by distinct transactions', function () {
    foreach (['Transaksi A', 'Transaksi B'] as $description) {
        JournalEntry::factory()->debit(10_000)->create([
            'voucher_number' => 'KBM001',
            'transaction_date' => '2026-09-01',
            'description' => $description,
            'account_id' => $this->accounts['expense']->id,
        ]);
    }

    expect(fn () => VoucherNumber::nextBatch('KBM', '2026-09-05', 1))
        ->toThrow(RuntimeException::class, 'Duplicate voucher KBM001 shared by several transactions.');
});

test('renumberScope closes gaps without changing chronological order', function () {
    $first = JournalEntry::factory()->debit(15_000)->create([
        'voucher_number' => 'KBM001',
        'transaction_date' => '2026-09-02',
        'account_id' => $this->accounts['expense']->id,
    ]);
    $later = JournalEntry::factory()->debit(50_000)->create([
        'voucher_number' => 'KBM005',
        'transaction_date' => '2026-09-12',
        'account_id' => $this->accounts['expense']->id,
    ]);

    VoucherNumber::renumberScope('KBM', '2026-09');

    expect($first->fresh()->voucher_number)->toBe('KBM001')
        ->and($later->fresh()->voucher_number)->toBe('KBM002');
});

test('nextBatch normalizes out-of-order vouchers without creating duplicates', function () {
    $sep10 = JournalEntry::factory()->debit(10_000)->create([
        'voucher_number' => 'KBM002',
        'transaction_date' => '2026-09-10',
        'description' => 'Item B',
        'account_id' => $this->accounts['expense']->id,
    ]);
    $sep15 = JournalEntry::factory()->debit(20_000)->create([
        'voucher_number' => 'KBM003',
        'transaction_date' => '2026-09-15',
        'description' => 'Item C',
        'account_id' => $this->accounts['expense']->id,
    ]);
    $sep20 = JournalEntry::factory()->debit(30_000)->create([
        'voucher_number' => 'KBM001',
        'transaction_date' => '2026-09-20',
        'description' => 'Item A',
        'account_id' => $this->accounts['expense']->id,
    ]);

    $reserved = VoucherNumber::nextBatch('KBM', '2026-09-12', 1);

    expect($reserved)->toBe(['KBM002'])
        ->and($sep10->fresh()->voucher_number)->toBe('KBM001')
        ->and($sep15->fresh()->voucher_number)->toBe('KBM003')
        ->and($sep20->fresh()->voucher_number)->toBe('KBM004');
});

test('alphanumeric prefixes generate unique sequential numbers and renumber cleanly', function () {
    $unit = BusinessUnit::factory()->create(['code' => 'UNIT123']);

    $first = VoucherNumber::next('KUNIT123', '2026-09-05', $unit->id)['number'];
    JournalEntry::factory()->debit(10_000)->for($unit)->create([
        'voucher_number' => $first,
        'transaction_date' => '2026-09-05',
        'description' => 'Pertama',
        'account_id' => $this->accounts['expense']->id,
    ]);

    $second = VoucherNumber::next('KUNIT123', '2026-09-10', $unit->id)['number'];
    $secondEntry = JournalEntry::factory()->debit(20_000)->for($unit)->create([
        'voucher_number' => $second,
        'transaction_date' => '2026-09-10',
        'description' => 'Kedua',
        'account_id' => $this->accounts['expense']->id,
    ]);

    expect($first)->toBe('KUNIT123001')
        ->and($second)->toBe('KUNIT123002');

    JournalEntry::where('voucher_number', 'KUNIT123001')->delete();
    VoucherNumber::renumberScope('KUNIT123', '2026-09', $unit->id);

    expect($secondEntry->fresh()->voucher_number)->toBe('KUNIT123001');
});

test('voucher batches reject a duplicate voucher even when merged transactions share the same description', function () {
    for ($i = 0; $i < 2; $i++) {
        JournalEntry::factory()->debit(10_000)->create([
            'voucher_number' => 'KBM001',
            'transaction_date' => '2026-09-01',
            'description' => 'Bayar Listrik',
            'account_id' => $this->accounts['expense']->id,
        ]);
    }

    expect(fn () => VoucherNumber::nextBatch('KBM', '2026-09-05', 1))
        ->toThrow(RuntimeException::class, 'Duplicate voucher KBM001 shared by several transactions.');
});
