<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        // NIS hanya unik per tenant; cocokkan password untuk memilih akun yang benar.
        $user = User::query()
            ->where('username', $data['username'])
            ->where('role', Role::Student)
            ->get()
            ->first(fn (User $candidate) => Hash::check($data['password'], $candidate->password));

        if ($user === null) {
            return response()->json(['message' => 'NIS atau password salah.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Akun Anda sedang dinonaktifkan.'], 403);
        }

        if ($user->tenant_id === null || $user->tenant?->is_active !== true) {
            return response()->json(['message' => 'Sekolah tidak aktif atau tidak terdaftar.'], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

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
}
