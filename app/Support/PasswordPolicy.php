<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

final class PasswordPolicy
{
    public const MIN_LENGTH = 8;

    /**
     * Rule shared by every password field and the password checklist.
     */
    public static function rule(): Password
    {
        $rule = Password::min(self::MIN_LENGTH)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols();

        return app()->isProduction() ? $rule->uncompromised() : $rule;
    }

    /**
     * @return array<int, array{label: string, passed: bool}>
     */
    public static function check(?string $password): array
    {
        $password = (string) $password;

        return [
            [
                'label' => 'Minimal '.self::MIN_LENGTH.' karakter',
                'passed' => mb_strlen($password) >= self::MIN_LENGTH,
            ],
            [
                'label' => 'Kombinasi huruf besar dan kecil',
                'passed' => preg_match('/\p{Lu}/u', $password) === 1 && preg_match('/\p{Ll}/u', $password) === 1,
            ],
            [
                'label' => 'Mengandung angka',
                'passed' => preg_match('/\pN/u', $password) === 1,
            ],
            [
                'label' => 'Mengandung simbol',
                'passed' => preg_match('/[\p{Z}\p{S}\p{P}]/u', $password) === 1,
            ],
        ];
    }

    /**
     * Random password that satisfies every rule above.
     */
    public static function generate(int $length = 16): string
    {
        // Ambiguous characters (0/O, 1/l/I) are left out so the password can be read aloud.
        $sets = [
            'ABCDEFGHJKLMNPQRSTUVWXYZ',
            'abcdefghijkmnopqrstuvwxyz',
            '23456789',
            '!@#$%&*?',
        ];

        $password = array_map(
            fn (string $set): string => $set[random_int(0, strlen($set) - 1)],
            $sets,
        );

        $pool = implode('', $sets);

        while (count($password) < $length) {
            $password[] = $pool[random_int(0, strlen($pool) - 1)];
        }

        shuffle($password);

        return implode('', $password);
    }
}
