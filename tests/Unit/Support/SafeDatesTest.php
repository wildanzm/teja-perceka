<?php

use App\Support\SafeDates;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-09-15 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('safe day parses valid dates and falls back to today', function () {
    expect(SafeDates::day('2026-08-20')->format('Y-m-d'))->toBe('2026-08-20')
        ->and(SafeDates::day(null)->format('Y-m-d'))->toBe('2026-09-15')
        ->and(SafeDates::day('not-a-date')->format('Y-m-d'))->toBe('2026-09-15');
});

test('safe day never returns a future date', function () {
    expect(SafeDates::day('2026-12-31')->format('Y-m-d'))->toBe('2026-09-15')
        ->and(SafeDates::day('2027-01-01')->format('Y-m-d'))->toBe('2026-09-15')
        ->and(SafeDates::day('2026-09-15')->format('Y-m-d'))->toBe('2026-09-15');
});

test('safe month validates strict year-month values', function () {
    expect(SafeDates::month('2026-04')->format('Y-m-d'))->toBe('2026-04-01')
        ->and(SafeDates::month('2026-4')->format('Y-m-d'))->toBe('2026-09-01')
        ->and(SafeDates::month('2026-13')->format('Y-m-d'))->toBe('2026-09-01');
});

test('safe month never returns a future month', function () {
    expect(SafeDates::month('2026-12')->format('Y-m-d'))->toBe('2026-09-01')
        ->and(SafeDates::month('2030-01')->format('Y-m-d'))->toBe('2026-09-01')
        ->and(SafeDates::month('2026-09')->format('Y-m-d'))->toBe('2026-09-01');
});

test('safe year clamps values and defaults invalid values', function () {
    expect(SafeDates::year('2025'))->toBe(2025)
        ->and(SafeDates::year('1995'))->toBe(2000)
        ->and(SafeDates::year('2150'))->toBe(2026)
        ->and(SafeDates::year('2026'))->toBe(2026)
        ->and(SafeDates::year('invalid'))->toBe(2026);
});

test('safe week returns the monday of the week and never a future week', function () {
    // 2026-09-15 is a Tuesday.
    expect(SafeDates::week('2026-09-15')->format('Y-m-d'))->toBe('2026-09-14')
        ->and(SafeDates::week('2026-12-31')->format('Y-m-d'))->toBe('2026-09-14')
        ->and(SafeDates::week(null)->format('Y-m-d'))->toBe('2026-09-14');
});

test('safe semester refuses semester 2 before july of the current year', function () {
    Carbon::setTestNow('2026-03-10 10:00:00');

    expect(SafeDates::semester('1', '2026'))->toBe('1')
        ->and(SafeDates::semester('2', '2026'))->toBe('1')
        ->and(SafeDates::semester('2', '2025'))->toBe('2')
        ->and(SafeDates::semester('9', '2025'))->toBe('1');

    Carbon::setTestNow('2026-07-01 00:00:00');
    expect(SafeDates::semester('2', '2026'))->toBe('2');
});

test('safe semester range of the first semester stops today', function () {
    Carbon::setTestNow('2026-03-10 10:00:00');

    [$start, $end] = SafeDates::semesterRange('1', '2026');
    expect($start->format('Y-m-d'))->toBe('2026-01-01')
        ->and($end->format('Y-m-d'))->toBe('2026-03-10');
});

test('safe semester range refuses an unstarted semester 2 of the current year', function () {
    Carbon::setTestNow('2026-03-10 10:00:00');

    [$start, $end] = SafeDates::semesterRange('2', '2026');
    expect($start->format('Y-m-d'))->toBe('2026-03-10')
        ->and($end->format('Y-m-d'))->toBe('2026-03-10');
});

test('safe semester range of the running semester 2 stops today', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::semesterRange('2', '2026');
    expect($start->format('Y-m-d'))->toBe('2026-07-01')
        ->and($end->format('Y-m-d'))->toBe('2026-09-15');
});

test('safe semester range of a completed semester is untouched', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::semesterRange('1', '2025');
    expect($start->format('Y-m-d'))->toBe('2025-01-01')
        ->and($end->format('Y-m-d'))->toBe('2025-06-30');
});

test('safe semester range of a future semester collapses onto today', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::semesterRange('2', '2031');
    expect($start->format('Y-m-d'))->toBe('2026-09-15')
        ->and($end->format('Y-m-d'))->toBe('2026-09-15');
});

test('safe year range is clamped to today', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::yearRange('2025');
    expect($start->format('Y-m-d'))->toBe('2025-01-01')
        ->and($end->format('Y-m-d'))->toBe('2025-12-31');
});

test('safe year range of the current year stops today', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::yearRange('2026');
    expect($start->format('Y-m-d'))->toBe('2026-01-01')
        ->and($end->format('Y-m-d'))->toBe('2026-09-15');
});

test('safe year range of a future year collapses onto today', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::yearRange('2031');
    expect($start->format('Y-m-d'))->toBe('2026-09-15')
        ->and($end->format('Y-m-d'))->toBe('2026-09-15');
});

test('safe month range of a past month covers the whole month', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::monthRange('2025-12');
    expect($start->format('Y-m-d'))->toBe('2025-12-01')
        ->and($end->format('Y-m-d'))->toBe('2025-12-31');
});

test('safe month range of the current month stops today', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::monthRange('2026-09');
    expect($start->format('Y-m-d'))->toBe('2026-09-01')
        ->and($end->format('Y-m-d'))->toBe('2026-09-15');
});

test('safe month range of a future month collapses onto today', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$start, $end] = SafeDates::monthRange('2031-12');
    expect($start->format('Y-m-d'))->toBe('2026-09-15')
        ->and($end->format('Y-m-d'))->toBe('2026-09-15');
});

test('safe ranges tolerate malformed months and extreme years without bypassing today', function () {
    Carbon::setTestNow('2026-09-15 10:00:00');

    [$invalidStart, $invalidEnd] = SafeDates::monthRange('2026-99');
    expect($invalidStart->format('Y-m-d'))->toBe('2026-09-01')
        ->and($invalidEnd->format('Y-m-d'))->toBe('2026-09-15');

    [$zeroStart, $zeroEnd] = SafeDates::monthRange('2026-00');
    expect($zeroStart->format('Y-m-d'))->toBe('2026-09-01')
        ->and($zeroEnd->format('Y-m-d'))->toBe('2026-09-15');

    [$farYearStart, $farYearEnd] = SafeDates::yearRange('10000');
    expect($farYearStart->format('Y-m-d'))->toBe('2026-09-15')
        ->and($farYearEnd->format('Y-m-d'))->toBe('2026-09-15');

    [$farSemStart, $farSemEnd] = SafeDates::semesterRange('1', '10000');
    expect($farSemStart->format('Y-m-d'))->toBe('2026-09-15')
        ->and($farSemEnd->format('Y-m-d'))->toBe('2026-09-15');

    [$sciStart, $sciEnd] = SafeDates::yearRange('1e30');
    expect($sciStart->format('Y-m-d'))->toBe('2026-01-01')
        ->and($sciEnd->format('Y-m-d'))->toBe('2026-09-15');

    [$negStart, $negEnd] = SafeDates::yearRange('-50');
    expect($negStart->format('Y-m-d'))->toBe('2026-01-01')
        ->and($negEnd->format('Y-m-d'))->toBe('2026-09-15');
});

test('canOpenSemester2 follows the calendar half-year', function () {
    expect(SafeDates::canOpenSemester2())->toBeTrue();

    Carbon::setTestNow('2026-01-15 10:00:00');
    expect(SafeDates::canOpenSemester2())->toBeFalse();
});

test('clampDateAttributes pins transaction dates to today at most', function () {
    expect(SafeDates::clampDateAttributes(['transaction_date' => '2026-11-01']))
        ->toMatchArray(['transaction_date' => '2026-09-15'])
        ->and(SafeDates::clampDateAttributes(['transaction_date' => '2026-02-03']))
        ->toMatchArray(['transaction_date' => '2026-02-03'])
        ->and(SafeDates::clampDateAttributes(['amount' => 5]))
        ->toMatchArray(['amount' => 5]);
});
