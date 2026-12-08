<?php

namespace App\Support;

use Closure;

class TenantContext
{
    private static ?int $tenantId = null;

    private static bool $bypass = false;

    public static function set(?int $tenantId): void
    {
        self::$tenantId = $tenantId;
    }

    public static function id(): ?int
    {
        return self::$tenantId;
    }

    public static function clear(): void
    {
        self::$tenantId = null;
        self::$bypass = false;
    }

    public static function isBypassed(): bool
    {
        return self::$bypass;
    }

    /**
     * Execute a callback within an explicit tenant context.
     *
     * @template T
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function runFor(?int $tenantId, Closure $callback): mixed
    {
        $previousTenantId = self::$tenantId;
        $previousBypass = self::$bypass;

        self::$tenantId = $tenantId;
        self::$bypass = false;

        try {
            return $callback();
        } finally {
            self::$tenantId = $previousTenantId;
            self::$bypass = $previousBypass;
        }
    }

    /**
     * Execute a callback without tenant scoping (for system seeders/Super Admin only).
     *
     * @template T
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function withoutTenant(Closure $callback): mixed
    {
        $previousBypass = self::$bypass;
        self::$bypass = true;

        try {
            return $callback();
        } finally {
            self::$bypass = $previousBypass;
        }
    }
}
