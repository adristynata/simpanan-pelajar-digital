<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ChangePasswordRequest;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    /**
     * Hash argon2id dummy untuk menyamakan waktu respons saat akun tidak ditemukan
     * (mencegah enumerasi NIS lewat perbedaan timing).
     */
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$NEpjNVdULkxNNUdoQmc5NQ$B8s9bzyn7iQckwMEHD3UYG23miRghOedTQ/Z3q/N5W0';

    private const MAX_FAILED_PER_ACCOUNT = 5;

    public function __construct(
        private readonly AuditService $audit,
        private readonly TokenService $tokens,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $schoolCode = $data['school_code'] ?? null;
        $username = (string) $data['username'];
        $password = (string) $data['password'];

        $accountKey = $this->accountThrottleKey($username, $schoolCode);

        if (RateLimiter::tooManyAttempts($accountKey, self::MAX_FAILED_PER_ACCOUNT)) {
            $seconds = RateLimiter::availableIn($accountKey);

            $this->audit->log('auth.api_login.locked', metadata: [
                'username' => $username,
                'school_code' => $schoolCode,
            ]);

            return response()->json([
                'message' => "Terlalu banyak percobaan login untuk akun ini. Coba lagi dalam {$seconds} detik.",
            ], 429, ['Retry-After' => $seconds]);
        }

        $candidates = $this->findCandidates($username, $schoolCode);

        $user = null;
        $matched = false;

        foreach ($candidates as $candidate) {
            if (Hash::check($password, $candidate->password)) {
                $user = $candidate;
                $matched = true;
                break;
            }
        }

        if (! $matched) {
            // Samakan biaya komputasi dengan jalur sukses.
            Hash::check($password, self::DUMMY_HASH);
            RateLimiter::hit($accountKey, 60);

            $this->audit->log('auth.api_login.failed', metadata: [
                'username' => $username,
                'school_code' => $schoolCode,
                'reason' => 'invalid_credentials',
            ]);

            return response()->json(['message' => 'NIS atau password salah.'], 401);
        }

        if (! $user->is_active) {
            RateLimiter::hit($accountKey, 60);

            $this->audit->log('auth.api_login.denied', $user, metadata: [
                'username' => $username,
                'school_code' => $schoolCode,
                'reason' => 'account_inactive',
            ], tenantId: $user->tenant_id);

            return response()->json(['message' => 'Akun Anda sedang dinonaktifkan.'], 403);
        }

        if ($user->tenant_id === null || $user->tenant?->is_active !== true) {
            RateLimiter::hit($accountKey, 60);

            $this->audit->log('auth.api_login.denied', $user, metadata: [
                'username' => $username,
                'school_code' => $schoolCode,
                'reason' => 'tenant_inactive',
            ], tenantId: $user->tenant_id);

            return response()->json(['message' => 'Sekolah tidak aktif atau tidak terdaftar.'], 403);
        }

        RateLimiter::clear($accountKey);

        $user->forceFill(['last_login_at' => now()])->save();

        $this->audit->log('auth.api_login.success', $user, actor: $user, tenantId: $user->tenant_id, metadata: [
            'username' => $username,
            'school_code' => $schoolCode,
        ]);

        return response()->json([
            'token' => $user->createToken('aplikasi-siswa')->plainTextToken,
            'user' => [
                'name' => $user->name,
                'username' => $user->username,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    /**
     * Ganti password siswa yang sedang login. Token lain dicabut,
     * token yang dipakai untuk request ini tetap berlaku.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            $this->audit->log('auth.password_changed', $user, metadata: [
                'channel' => 'api',
                'result' => 'failed',
                'reason' => 'current_password_mismatch',
            ], tenantId: $user->tenant_id);

            return response()->json([
                'message' => 'Password saat ini salah.',
                'errors' => ['current_password' => ['Password saat ini salah.']],
            ], 422);
        }

        $user->forceFill(['password' => $data['password']])->save();

        $current = $user->currentAccessToken();
        $keepTokenId = $current instanceof \Laravel\Sanctum\PersonalAccessToken ? (int) $current->getKey() : null;

        $revoked = $this->tokens->revokeOtherTokens($user, $keepTokenId);

        $this->audit->log('auth.password_changed', $user, metadata: [
            'channel' => 'api',
            'result' => 'success',
            'revoked_tokens' => $revoked,
        ], tenantId: $user->tenant_id);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function findCandidates(string $username, ?string $schoolCode)
    {
        if ($schoolCode !== null) {
            $tenant = Tenant::query()->where('school_code', $schoolCode)->first();

            if ($tenant === null) {
                return collect();
            }

            return User::query()
                ->where('tenant_id', $tenant->id)
                ->where('username', $username)
                ->where('role', Role::Student)
                ->limit(1)
                ->get();
        }

        // Klien lama tanpa school_code: NIS unik per tenant, jadi kandidat bisa lebih dari satu.
        // Batasi jumlah hash yang dicek agar tidak bisa dipakai membanjiri CPU.
        return User::query()
            ->where('username', $username)
            ->where('role', Role::Student)
            ->limit(10)
            ->get();
    }

    private function accountThrottleKey(string $username, ?string $schoolCode): string
    {
        // Sengaja tidak memakai IP: batas harus mengikuti akun agar serangan
        // dari banyak IP (distributed brute force) tetap terkunci.
        return 'api-login:'.strtolower($username).'|'.($schoolCode ?? '-');
    }
}
