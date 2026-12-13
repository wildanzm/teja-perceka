<?php

use App\Support\PasswordPolicy;

test('a generated password satisfies every checklist rule', function () {
    foreach (range(1, 200) as $attempt) {
        $password = PasswordPolicy::generate();

        expect(strlen($password))->toBe(16);

        foreach (PasswordPolicy::check($password) as $check) {
            expect($check['passed'])->toBeTrue("{$check['label']} failed for {$password}");
        }
    }
});

test('the checklist rejects a weak password', function () {
    $checks = collect(PasswordPolicy::check('pass'))->pluck('passed', 'label');

    expect($checks['Minimal 8 karakter'])->toBeFalse()
        ->and($checks['Kombinasi huruf besar dan kecil'])->toBeFalse()
        ->and($checks['Mengandung angka'])->toBeFalse()
        ->and($checks['Mengandung simbol'])->toBeFalse();
});

test('the checklist stays empty for an empty password', function () {
    expect(collect(PasswordPolicy::check(''))->every(fn (array $check): bool => $check['passed'] === false))->toBeTrue();
});
