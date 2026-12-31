<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $student = $request->user()->student()->first();

        abort_if($student === null, 404, 'Data siswa tidak ditemukan.');

        $paginator = $student->transactions()
            ->with(['recorder:id,name', 'reversalOf:id,reference_number'])
            ->orderByDesc('transacted_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn (Transaction $transaction) => [
                'reference_number' => $transaction->reference_number,
                'type' => $transaction->type->value,
                'is_reversal' => $transaction->isReversal(),
                'reversal_of' => $transaction->reversalOf?->reference_number,
                'amount' => $transaction->amount,
                'balance_after' => $transaction->balance_after,
                'notes' => $transaction->notes,
                'transacted_at' => $transaction->transacted_at?->toISOString(),
                'recorded_by' => $transaction->recorder?->name,
            ]);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
