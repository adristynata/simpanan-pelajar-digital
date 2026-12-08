<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $student = $request->user()->student()
            ->with('schoolClass:id,name,academic_year')
            ->first();

        abort_if($student === null, 404, 'Data siswa tidak ditemukan.');

        $account = $student->savingsAccount;

        return response()->json([
            'data' => [
                'nis' => $student->nis,
                'full_name' => $student->full_name,
                'class' => $student->schoolClass?->name,
                'academic_year' => $student->schoolClass?->academic_year,
                'account' => $account === null ? null : [
                    'account_number' => $account->account_number,
                    'balance' => $account->balance,
                    'current_streak' => $account->current_streak,
                    'longest_streak' => $account->longest_streak,
                ],
            ],
        ]);
    }
}
