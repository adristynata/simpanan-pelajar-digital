<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TransactionType;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidTransactionException;
use App\Http\Controllers\Controller;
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

    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdminTenant(), 403);

        $transactions = Transaction::query()
            ->with(['student:id,nis,full_name', 'recorder:id,name'])
            ->when($request->filled('student_id'), fn ($q) => $q->where('student_id', $request->integer('student_id')))
            ->latest('transacted_at')
            ->paginate(20)
            ->withQueryString();

        return view('tenant.transactions.index', ['transactions' => $transactions]);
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
}