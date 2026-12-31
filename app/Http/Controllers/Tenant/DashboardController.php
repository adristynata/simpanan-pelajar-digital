<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\SavingsAccount;
use App\Models\Student;
use App\Models\Theme;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $totalBalance = (float) SavingsAccount::query()->sum('balance');
        $totalStudents = Student::query()->count();
        $activeStudents = Student::query()->where('is_active', true)->count();

        $totalDeposits = (float) Transaction::query()
            ->where('type', TransactionType::Deposit->value)
            ->sum('amount');

        // Koreksi atas setoran tercatat sebagai penarikan (dan sebaliknya), jadi total bersih
        // cukup dihitung dari seluruh entri bertanda, tanpa mengurangi dua kali.
        $totalWithdrawals = (float) Transaction::query()
            ->where('type', TransactionType::Withdrawal->value)
            ->sum('amount');

        $recentTransactions = Transaction::query()
            ->with(['student:id,full_name,nis', 'recorder:id,name'])
            ->latest('transacted_at')
            ->limit(8)
            ->get();

        return view('tenant.dashboard', [
            'totalBalance' => $totalBalance,
            'totalStudents' => $totalStudents,
            'activeStudents' => $activeStudents,
            'totalDeposits' => $totalDeposits,
            'totalWithdrawals' => $totalWithdrawals,
            'recentTransactions' => $recentTransactions,
            'themes' => Theme::query()->where('is_active', true)->orderBy('name')->get(),
            'currentTheme' => $request->user()?->tenant?->activeTheme(),
            'eventDate' => $request->user()?->tenant?->event_date,
        ]);
    }
}
