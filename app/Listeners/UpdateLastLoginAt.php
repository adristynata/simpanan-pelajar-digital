<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

class UpdateLastLoginAt
{
    public function handle(Login $event): void
    {
        DB::table('users')
            ->where('id', $event->user->getAuthIdentifier())
            ->update(['last_login_at' => now()]);
    }
}