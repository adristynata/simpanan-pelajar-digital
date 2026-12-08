<?php

namespace App\Support;

class SensitiveMasker
{
    /**
     * Keys whose values must be masked before persisting to audit logs.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'remember_token',
        'access_token',
        'secret',
        'app_key',
        'phone',
        'parent_phone',
        'nisn',
        'address',
        'pin',
    ];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function mask(array $data): array
    {
        $masked = [];

        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (is_array($value)) {
                $masked[$key] = self::mask($value);
                continue;
            }

            if (self::isSensitiveKey($normalizedKey)) {
                $masked[$key] = self::maskScalar($normalizedKey, $value);
                continue;
            }

            $masked[$key] = $value;
        }

        return $masked;
    }

    private static function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($key === $sensitive || str_contains($key, 'password') || str_contains($key, 'token') || str_contains($key, 'secret')) {
                return true;
            }
        }

        return false;
    }

    private static function maskScalar(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '[EMPTY]';
        }

        if (str_contains($key, 'password') || str_contains($key, 'token') || str_contains($key, 'secret') || $key === 'pin') {
            return '[REDACTED]';
        }

        $str = (string) $value;
        $len = mb_strlen($str);

        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return mb_substr($str, 0, 2).str_repeat('*', max(2, $len - 4)).mb_substr($str, -2);
    }
}
