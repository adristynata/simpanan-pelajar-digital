<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class TokenService
{
    /**
     * Cabut semua token API milik satu user.
     */
    public function revokeAllForUser(User $user): int
    {
        return $user->tokens()->delete();
    }

    /**
     * Cabut semua token API user kecuali token yang sedang dipakai (jika diketahui).
     */
    public function revokeOtherTokens(User $user, ?int $keepTokenId): int
    {
        $query = $user->tokens();

        if ($keepTokenId !== null) {
            $query->whereKeyNot($keepTokenId);
        }

        return $query->delete();
    }

    /**
     * Cabut semua token API milik seluruh user dalam satu tenant.
     */
    public function revokeForTenant(int $tenantId): int
    {
        $userIds = User::query()->where('tenant_id', $tenantId)->pluck('id');

        if ($userIds->isEmpty()) {
            return 0;
        }

        return PersonalAccessToken::query()
            ->where('tokenable_type', (new User())->getMorphClass())
            ->whereIn('tokenable_id', $userIds)
            ->delete();
    }

    /**
     * Hapus sesi web (tabel sessions) milik satu user.
     */
    public function revokeSessionsForUser(User $user): int
    {
        if (! Schema::hasTable('sessions')) {
            return 0;
        }

        return DB::table('sessions')->where('user_id', $user->getKey())->delete();
    }

    /**
     * Hapus sesi web milik seluruh user dalam satu tenant.
     */
    public function revokeSessionsForTenant(int $tenantId): int
    {
        if (! Schema::hasTable('sessions')) {
            return 0;
        }

        $userIds = User::query()->where('tenant_id', $tenantId)->pluck('id');

        if ($userIds->isEmpty()) {
            return 0;
        }

        return DB::table('sessions')->whereIn('user_id', $userIds)->delete();
    }
}
