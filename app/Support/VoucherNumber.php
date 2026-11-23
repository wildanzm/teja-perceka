<?php

namespace App\Support;

use App\Models\JournalEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for chronological voucher number sequencing.
 *
 * Scope: prefix + YYYY-MM(transaction_date) + business_unit_id.
 * New vouchers take their chronological slot by date while later vouchers
 * shift forward so date order and sequence numbers always stay aligned.
 */
class VoucherNumber
{
    private const SEQUENCE_PAD_LENGTH = 3;

    private const LOCK_TTL_SECONDS = 15;

    private const LOCK_WAIT_SECONDS = 10;

    private const BULK_UPDATE_CHUNK_SIZE = 200;

    /** @var array<string, bool> */
    private static array $heldLocks = [];

    /**
     * Reserve a single chronological voucher number for the given scope.
     *
     * @return array{prefix: string, number: string, sequence: int}
     */
    public static function next(string $prefix, string $date, ?int $businessUnitId = null): array
    {
        $number = self::nextBatch($prefix, $date, 1, $businessUnitId)[0];

        return [
            'prefix' => $prefix,
            'number' => $number,
            'sequence' => (int) self::sequenceOf($number, $prefix),
        ];
    }

    /**
     * Extract the alphabetic prefix of a standard voucher number (e.g. DSB003 -> DSB).
     * Returns null for non-standard formats (e.g. ADJ-001).
     */
    public static function prefixOf(string $voucherNumber): ?string
    {
        if (! preg_match('/^([A-Z]+)(\d+)$/', $voucherNumber, $matches)) {
            return null;
        }

        return $matches[1];
    }

    /**
     * Extract the integer sequence of a voucher belonging to a known prefix.
     * Supports prefixes containing digits or hyphens (e.g. alphanumeric unit codes).
     */
    public static function sequenceOf(string $voucherNumber, string $prefix): ?int
    {
        if ($prefix === '' || ! str_starts_with($voucherNumber, $prefix)) {
            return null;
        }

        $suffix = substr($voucherNumber, strlen($prefix));

        if ($suffix === '' || ! ctype_digit($suffix)) {
            return null;
        }

        return (int) $suffix;
    }

    /**
     * Serialize voucher reads, renumbering, and writes across one or more scopes
     * ([prefix, YYYY-MM, unitId]). Lock keys are sorted deterministically to
     * prevent deadlocks and are re-entrant within the same PHP process.
     *
     * @template T
     *
     * @param  array<int, array{0: string, 1: string, 2: ?int}>  $scopes
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withScopeLocks(array $scopes, callable $callback): mixed
    {
        $keys = [];

        foreach ($scopes as [$prefix, $month, $unitId]) {
            $key = sprintf('voucher_number:%s:%s:%s', $prefix, $month, $unitId ?? 'bumdes');

            if (! isset(self::$heldLocks[$key])) {
                $keys[$key] = true;
            }
        }

        if ($keys === []) {
            return $callback();
        }

        $sortedKeys = array_keys($keys);
        sort($sortedKeys);

        $runner = $callback;

        foreach (array_reverse($sortedKeys) as $key) {
            $next = $runner;
            $runner = static function () use ($key, $next): mixed {
                return Cache::lock($key, self::LOCK_TTL_SECONDS)
                    ->block(self::LOCK_WAIT_SECONDS, static function () use ($key, $next): mixed {
                        self::$heldLocks[$key] = true;

                        try {
                            return $next();
                        } finally {
                            unset(self::$heldLocks[$key]);
                        }
                    });
            };
        }

        return $runner();
    }

    /**
     * Close numbering gaps and restore strict chronological order within a scope
     * (prefix + YYYY-MM + unit). Already-sequential scopes are untouched.
     */
    public static function renumberScope(string $prefix, string $month, ?int $unitId = null): void
    {
        self::withScopeLocks([[$prefix, $month, $unitId]], function () use ($prefix, $month, $unitId): void {
            $monthStart = $month.'-01';

            $rows = self::scopedQuery($prefix, $month, $unitId)
                ->lockForUpdate()
                ->orderBy('transaction_date')
                ->orderBy('id')
                ->get(['id', 'voucher_number', 'transaction_date', 'daily_transaction_id', 'description'])
                ->filter(fn (JournalEntry $row): bool => self::sequenceOf((string) $row->voucher_number, $prefix) !== null);

            $pairs = $rows
                ->groupBy(fn (JournalEntry $row): string => $row->voucher_number.'|'.($row->daily_transaction_id ?? 'null').'|'.$row->description)
                ->map(fn ($group): array => [
                    'ids' => $group->pluck('id')->map(fn ($id): int => (int) $id)->all(),
                    'old' => (string) $group->first()->voucher_number,
                    'date' => Carbon::parse($group->min('transaction_date'))->format('Y-m-d'),
                    'firstId' => (int) $group->min('id'),
                ])
                ->sortBy([['date', 'asc'], ['firstId', 'asc']])
                ->values();

            $baseOffset = self::openingBalanceOffset($prefix, $monthStart);

            /** @var array<string, list<int>> $assignments */
            $assignments = [];

            foreach ($pairs as $index => $pair) {
                $targetNumber = self::formatNumber($prefix, $index + 1 + $baseOffset);

                if ($pair['old'] !== $targetNumber) {
                    $assignments[$targetNumber] = $pair['ids'];
                }
            }

            self::bulkUpdateVoucherNumbers($assignments);
        });
    }

    /**
     * Reserve $count sequential voucher numbers at their chronological slot.
     *
     * @return list<string>
     */
    public static function nextBatch(string $prefix, string $date, int $count, ?int $businessUnitId = null): array
    {
        if ($count < 1) {
            throw new \InvalidArgumentException('Batch voucher minimal 1.');
        }

        $day = Carbon::parse($date)->format('Y-m-d');
        $month = substr($day, 0, 7);

        return self::withScopeLocks([[$prefix, $month, $businessUnitId]], function () use ($prefix, $day, $month, $count, $businessUnitId): array {
            return DB::transaction(function () use ($prefix, $day, $month, $count, $businessUnitId): array {
                $rows = self::scopedQuery($prefix, $month, $businessUnitId)
                    ->lockForUpdate()
                    ->orderBy('transaction_date')
                    ->orderBy('id')
                    ->get(['id', 'voucher_number', 'transaction_date', 'daily_transaction_id', 'description', 'debit']);

                /** @var array<string, array{date: string, ids: list<int>, combos: array<string, true>, debitCount: int}> $vouchers */
                $vouchers = [];

                foreach ($rows as $row) {
                    $voucherNumber = (string) $row->voucher_number;

                    if (self::sequenceOf($voucherNumber, $prefix) === null) {
                        continue;
                    }

                    $vouchers[$voucherNumber]['date'] ??= Carbon::parse($row->transaction_date)->format('Y-m-d');
                    $vouchers[$voucherNumber]['ids'][] = (int) $row->id;
                    $vouchers[$voucherNumber]['combos'][($row->daily_transaction_id ?? 'null').'|'.$row->description] = true;
                    $vouchers[$voucherNumber]['debitCount'] ??= 0;

                    if ((float) $row->debit > 0) {
                        $vouchers[$voucherNumber]['debitCount']++;
                    }
                }

                // Refuse to compound an existing corruption where two distinct
                // transactions already share one voucher number in this scope
                // (even when both transactions happen to have the same description).
                foreach ($vouchers as $number => $voucher) {
                    if (count($voucher['combos']) > 1 || $voucher['debitCount'] > 1) {
                        throw new \RuntimeException(
                            "Duplicate voucher {$number} shared by several transactions. "
                            .'Silakan perbaiki data jurnal secara manual.'
                        );
                    }
                }

                $orderedKeys = array_keys($vouchers);
                $ordered = array_values($vouchers);
                $sequences = array_map(
                    fn (string $key): int => (int) self::sequenceOf($key, $prefix),
                    $orderedKeys
                );

                $baseOffset = self::openingBalanceOffset($prefix, $month.'-01');
                $insertIndex = self::findInsertionRank($ordered, $day);

                /** @var array<string, list<int>> $assignments */
                $assignments = [];

                if (! self::isStrictlyAscending($sequences)) {
                    // Existing sequences are out of chronological order: normalize every
                    // voucher into its exact positional slot so shifts can never collide.
                    foreach ($ordered as $i => $voucher) {
                        $targetSeq = $i < $insertIndex
                            ? $baseOffset + $i + 1
                            : $baseOffset + $i + 1 + $count;
                        $targetNumber = self::formatNumber($prefix, $targetSeq);

                        if ($orderedKeys[$i] !== $targetNumber) {
                            $assignments[$targetNumber] = $voucher['ids'];
                        }
                    }

                    $startSequence = $baseOffset + $insertIndex + 1;
                } else {
                    for ($i = count($ordered) - 1; $i >= $insertIndex; $i--) {
                        $targetNumber = self::formatNumber($prefix, $sequences[$i] + $count);
                        $assignments[$targetNumber] = $ordered[$i]['ids'];
                    }

                    $maxExisting = $sequences !== [] ? max($sequences) : 0;
                    $isAppend = $insertIndex >= count($ordered);
                    $base = $isAppend
                        ? max($maxExisting, $baseOffset + $insertIndex)
                        : $sequences[$insertIndex];

                    $startSequence = $isAppend ? $base + 1 : $base;
                }

                self::bulkUpdateVoucherNumbers($assignments);

                $numbers = [];
                for ($i = 0; $i < $count; $i++) {
                    $numbers[] = self::formatNumber($prefix, $startSequence + $i);
                }

                return $numbers;
            });
        });
    }

    /**
     * Build a SARGable monthly scope query (uses half-open date bounds so B-tree
     * indexes on transaction_date remain usable on MySQL, PostgreSQL, and SQLite).
     *
     * @return Builder<JournalEntry>
     */
    private static function scopedQuery(string $prefix, string $month, ?int $unitId): Builder
    {
        $monthStart = $month.'-01';
        $nextMonthStart = Carbon::parse($monthStart)->addMonth()->format('Y-m-d');

        return JournalEntry::query()
            ->where('voucher_number', 'like', $prefix.'%')
            ->where('transaction_date', '>=', $monthStart)
            ->where('transaction_date', '<', $nextMonthStart)
            ->when(
                $unitId !== null,
                fn (Builder $query): Builder => $query->where('business_unit_id', $unitId),
                fn (Builder $query): Builder => $query->whereNull('business_unit_id')
            );
    }

    /**
     * Reserve DBM001 for BUMDes opening cash balance when a prior balance exists.
     */
    private static function openingBalanceOffset(string $prefix, string $monthStart): int
    {
        if ($prefix === 'DBM' && BumdesCashBalance::getOpeningBalance($monthStart) > 0) {
            return 1;
        }

        return 0;
    }

    /**
     * Find the chronological slot index right after the last voucher dated before $day.
     *
     * @param  list<array{date: string, ids: list<int>, combos: array<string, true>, debitCount: int}>  $ordered
     */
    private static function findInsertionRank(array $ordered, string $day): int
    {
        $rank = 0;

        foreach ($ordered as $voucher) {
            if ($voucher['date'] < $day) {
                $rank++;
            } else {
                break;
            }
        }

        return $rank;
    }

    /**
     * @param  list<int>  $sequences
     */
    private static function isStrictlyAscending(array $sequences): bool
    {
        for ($i = 1, $total = count($sequences); $i < $total; $i++) {
            if ($sequences[$i] <= $sequences[$i - 1]) {
                return false;
            }
        }

        return true;
    }

    private static function formatNumber(string $prefix, int $sequence): string
    {
        return $prefix.str_pad((string) $sequence, self::SEQUENCE_PAD_LENGTH, '0', STR_PAD_LEFT);
    }

    /**
     * Apply voucher number reassignments using chunked parameterized CASE updates
     * instead of N+1 individual UPDATE queries while holding scope locks.
     *
     * @param  array<string, list<int>>  $assignments
     */
    private static function bulkUpdateVoucherNumbers(array $assignments): void
    {
        if ($assignments === []) {
            return;
        }

        /** @var array<int, string> $rowUpdates */
        $rowUpdates = [];

        foreach ($assignments as $voucherNumber => $ids) {
            foreach ($ids as $id) {
                $rowUpdates[(int) $id] = $voucherNumber;
            }
        }

        $table = (new JournalEntry)->getTable();
        $timestamp = now()->toDateTimeString();

        foreach (array_chunk($rowUpdates, self::BULK_UPDATE_CHUNK_SIZE, true) as $chunk) {
            $cases = [];
            $bindings = [];
            $ids = [];

            foreach ($chunk as $id => $voucherNumber) {
                $cases[] = 'WHEN ? THEN ?';
                $bindings[] = $id;
                $bindings[] = $voucherNumber;
                $ids[] = $id;
            }

            $bindings[] = $timestamp;
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $sql = sprintf(
                'UPDATE %s SET voucher_number = CASE id %s END, updated_at = ? WHERE id IN (%s)',
                $table,
                implode(' ', $cases),
                $placeholders
            );

            DB::update($sql, [...$bindings, ...$ids]);
        }
    }
}
