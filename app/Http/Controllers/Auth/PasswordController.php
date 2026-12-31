<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\TokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request, AuditService $audit, TokenService $tokens): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        // Sesi lain dan token API lama tidak boleh tetap hidup setelah password diganti.
        $revokedTokens = $tokens->revokeAllForUser($user);
        $revokedSessions = 0;

        if (config('session.driver') === 'database' && $request->hasSession()) {
            $revokedSessions = DB::table('sessions')
                ->where('user_id', $user->getKey())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        $audit->log('auth.password_changed', $user, metadata: [
            'channel' => 'web',
            'revoked_tokens' => $revokedTokens,
            'revoked_sessions' => $revokedSessions,
        ], tenantId: $user->tenant_id);

        return back()->with('status', 'password-updated');
    }
}
