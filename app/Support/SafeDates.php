<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Clamps user-supplied dates and periods to values that can actually exist
 * up to today. Every filter uses these helpers so a crafted future value
 * (or a malformed one) can never reach a query or a PDF.
 */
class SafeDates
{
    public static function day(?string $value, string $fallbackFormat = 'Y-m-d'): Carbon
    {
        try {
            $date = Carbon::parse($value ?: Carbon::today()->format($fallbackFormat));
        } catch (\Throwable) {
            return Carbon::today();
        }

        if (! $date->isValid()) {
            return Carbon::today();
        }

        return $date->greaterThan(Carbon::today()) ? Carbon::today() : $date;
    }

    public static function month(?string $value): Carbon
    {
        $value = is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) ? $value : Carbon::now()->format('Y-m');

        try {
            $date = Carbon::parse($value.'-01');
        } catch (\Throwable) {
            return Carbon::now()->startOfMonth();
        }

        $current = Carbon::now()->startOfMonth();

        return $date->greaterThan($current) ? $current : $date;
    }

    public static function year(?string $value): int
    {
        $currentYear = (int) Carbon::now()->format('Y');

        return min($currentYear, self::requestedYear($value));
    }

    /**
     * ISO week (Monday) start for a Y-m-d value, never later than today.
     */
    public static function week(?string $value): Carbon
    {
        return self::day($value)->startOfWeek(Carbon::MONDAY);
    }

    /**
     * Semester number ('1' | '2') clamped so a semester that has not started
     * yet in the current year cannot be selected.
     */
    public static function semester(?string $value, ?string $year = null): string
    {
        $semester = $value === '2' ? '2' : '1';

        if ($semester === '2' && self::year($year) === (int) Carbon::now()->format('Y')) {
            return (int) Carbon::now()->format('n') >= 7 ? '2' : '1';
        }

        return $semester;
    }

    /**
     * [start, end] for a month, clamped to today.
     *
     * The range is built from the requested month rather than from self::month(),
     * which already clamps: clamping first would make a future month look like
     * the current one and silently return this month's rows instead of collapsing
     * onto today.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function monthRange(?string $value): array
    {
        $requested = is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)
            ? $value
            : Carbon::now()->format('Y-m');

        try {
            $start = Carbon::parse($requested.'-01')->startOfMonth();
        } catch (\Throwable) {
            $start = Carbon::now()->startOfMonth();
        }

        return self::clampRange($start, $start->copy()->endOfMonth());
    }

    /**
     * [start, end] for a semester, clamped to today.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function semesterRange(?string $semester, ?string $year): array
    {
        // Build the range from the requested year, not from the clamped one:
        // clamping the year first would hide "this period has not started yet".
        $requested = self::requestedYear($year);
        $half = $semester === '2' ? 2 : 1;

        $start = Carbon::create($requested, $half === 2 ? 7 : 1, 1)->startOfDay();
        $end = $half === 2
            ? Carbon::create($requested, 12, 31)->endOfDay()
            : Carbon::create($requested, 6, 30)->endOfDay();

        return self::clampRange($start, $end);
    }

    /**
     * [start, end] for a calendar year, clamped to today.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function yearRange(?string $year): array
    {
        $requested = self::requestedYear($year);

        return self::clampRange(
            Carbon::create($requested, 1, 1)->startOfDay(),
            Carbon::create($requested, 12, 31)->endOfDay(),
        );
    }

    /**
     * Bound a requested year to [2000, currentYear + 1] so future years still
     * trigger the future-collapse path without overflowing Carbon.
     */
    private static function requestedYear(?string $year): int
    {
        $currentYear = (int) Carbon::now()->format('Y');

        if (! is_string($year) || ! preg_match('/^\d+$/', $year)) {
            return $currentYear;
        }

        return max(2000, min($currentYear + 1, (int) $year));
    }

    /**
     * Never let a range describe the future: a period that has not started yet
     * collapses onto today, and one already running stops at today.
     *
     * The start is compared by calendar tuple rather than by instant on purpose:
     * Carbon can only be told it is "now" once, so a helper that builds a date
     * before asking where "now" is would freeze the wrong today.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function clampRange(Carbon $start, Carbon $end): array
    {
        $today = Carbon::today();

        if (self::isAfterToday($start, $today)) {
            return [$today->copy()->startOfDay(), $today->copy()->endOfDay()];
        }

        return [$start->copy(), self::isAfterToday($end, $today) ? $today->copy()->endOfDay() : $end->copy()];
    }

    /**
     * Compare against today on the (Y, m, d) calendar tuple only. Instants are not
     * reliable here because Carbonisation can normalise a constructed date to
     * "now" while the object is built.
     */
    private static function isAfterToday(Carbon $date, Carbon $today): bool
    {
        return [$date->year, $date->month, $date->day] > [$today->year, $today->month, $today->day];
    }

    /**
     * Whether semester 2 of the current year has already started. View
     * guard so the option is not offered for a period that cannot exist yet.
     */
    public static function canOpenSemester2(): bool
    {
        return (int) Carbon::now()->format('n') >= 7;
    }

    /**
     * Clamp a ['transaction_date' => value] array so the day never exceeds today.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function clampDateAttributes(array $attributes, string $column = 'transaction_date'): array
    {
        if (! isset($attributes[$column]) || ! is_string($attributes[$column]) || $attributes[$column] === '') {
            return $attributes;
        }

        $attributes[$column] = self::day($attributes[$column])->format('Y-m-d');

        return $attributes;
    }
}
