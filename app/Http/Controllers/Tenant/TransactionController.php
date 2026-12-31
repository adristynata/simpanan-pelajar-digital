<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidTransactionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\FilterTransactionRequest;
use App\Http\Requests\Tenant\ReverseTransactionRequest;
use App\Http\Requests\Tenant\StoreTransactionRequest;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    public function index(FilterTransactionRequest $request): View
    {
        abort_unless($request->user()->isAdminTenant(), 403);

        $filters = $request->validated();

        $transactions = Transaction::query()
            ->with([
                'student:id,nis,full_name',
                'recorder:id,name',
                'reversedBy:id,reference_number,transacted_at',
            ])
            ->filtered($filters)
            ->latest('transacted_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('tenant.transactions.index', [
            'transactions' => $transactions,
            'filters' => $filters,
            'students' => Student::query()->orderBy('full_name')->get(['id', 'nis', 'full_name']),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->isAdminTenant(), 403);

        $students = Student::query()
            ->where('is_active', true)
            ->with('savingsAccount:id,student_id,balance')
            ->orderBy('full_name')
            ->get(['id', 'nis', 'full_name']);

        return view('tenant.transactions.create', ['students' => $students]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Student dicari lewat TenantScope, jadi siswa sekolah lain otomatis tidak ditemukan.
        $student = Student::query()->findOrFail($data['student_id']);

        try {
            $transaction = $this->transactions->record(
                student: $student,
                type: TransactionType::from($data['type']),
                amount: $data['amount'],
                actor: $request->user(),
                idempotencyKey: $data['idempotency_key'],
                notes: $data['notes'] ?? null,
            );
        } catch (InsufficientBalanceException|InvalidTransactionException $e) {
            return back()
                ->withInput()
                ->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()
            ->route('tenant.transactions.index')
            ->with('status', "Transaksi {$transaction->reference_number} berhasil dicatat.");
    }

    public function reverse(ReverseTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('reverse', $transaction);

        $data = $request->validated();

        try {
            $reversal = $this->transactions->reverse(
                original: $transaction,
                actor: $request->user(),
                notes: $data['notes'],
                idempotencyKey: $data['idempotency_key'],
            );
        } catch (InsufficientBalanceException|InvalidTransactionException $e) {
            return back()
                ->withInput()
                ->withErrors(['notes' => $e->getMessage()]);
        }

        return redirect()
            ->route('tenant.transactions.index')
            ->with('status', "Transaksi {$transaction->reference_number} dibatalkan dengan koreksi {$reversal->reference_number}.");
    }
}
