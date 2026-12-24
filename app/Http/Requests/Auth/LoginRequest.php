<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use App\Services\AuditService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'login_role' => ['nullable', 'string', Rule::in([Role::AdminTenant->value, Role::SuperAdmin->value])],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60);
            app(AuditService::class)->log('auth.login.failed', metadata: ['email' => $this->string('email')->toString()]);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();

        if (! $user || ! $user->is_active) {
            Auth::logout();
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang dinonaktifkan.',
            ]);
        }

        if ($user->role === Role::Student) {
            Auth::logout();
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'email' => 'Akun siswa hanya dapat masuk melalui aplikasi mobile Android.',
            ]);
        }

        $expectedRole = $this->resolveExpectedRole();
        if ($expectedRole !== null && $user->role !== $expectedRole) {
            Auth::logout();
            RateLimiter::hit($this->throttleKey(), 60);
            app(AuditService::class)->log('auth.login.role_mismatch', metadata: [
                'email' => $this->string('email')->toString(),
                'expected_role' => $expectedRole->value,
                'actual_role' => $user->role?->value,
            ]);

            $targetLabel = $user->role === Role::SuperAdmin ? 'Super Admin' : 'Admin Bank';

            throw ValidationException::withMessages([
                'email' => "Akun ini terdaftar sebagai {$targetLabel}. Silakan pilih peran {$targetLabel} di bawah.",
            ]);
        }

        if (! $user->isSuperAdmin() && ($user->tenant_id === null || ! $user->tenant?->is_active)) {
            Auth::logout();
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'email' => 'Sekolah/tenant tidak aktif. Hubungi Super Admin.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    private function resolveExpectedRole(): ?Role
    {
        if ($this->routeIs('login.admin-bank.store')) {
            return Role::AdminTenant;
        }

        if ($this->routeIs('login.super-admin.store')) {
            return Role::SuperAdmin;
        }

        $roleInput = $this->input('login_role');

        return is_string($roleInput) && $roleInput !== '' ? Role::tryFrom($roleInput) : null;
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));
        app(AuditService::class)->log('auth.login.locked', metadata: ['email' => $this->string('email')->toString()]);

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
