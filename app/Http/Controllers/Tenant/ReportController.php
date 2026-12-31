<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\FilterTransactionRequest;
use App\Models\Transaction;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function transactionsCsv(FilterTransactionRequest $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->isAdminTenant() && $user->tenant_id, 403);

        $filters = $request->validated();

        $query = Transaction::query()
            ->where('tenant_id', $user->tenant_id)
            ->with(['student:id,nis,full_name', 'recorder:id,name', 'reversalOf:id,reference_number'])
            ->filtered($filters)
            ->orderBy('transacted_at')
            ->orderBy('id');

        $this->audit->log(
            'report.exported',
            $user,
            newValues: [
                'report' => 'transactions_csv',
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
                'type' => $filters['type'] ?? null,
                'student_id' => $filters['student_id'] ?? null,
            ],
            tenantId: (int) $user->tenant_id,
        );

        $filename = 'transaksi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Waktu', 'Referensi', 'NIS', 'Nama Siswa', 'Jenis', 'Nominal', 'Saldo Sebelum', 'Saldo Sesudah', 'Catatan', 'Dicatat Oleh', 'Koreksi Dari']);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $trx) {
                    fputcsv($out, [
                        $trx->transacted_at?->format('Y-m-d H:i:s'),
                        $trx->reference_number,
                        $this->safe($trx->student?->nis),
                        $this->safe($trx->student?->full_name),
                        $trx->isReversal() ? 'Koreksi' : $trx->type->label(),
                        $trx->amount,
                        $trx->balance_before,
                        $trx->balance_after,
                        $this->safe($trx->notes),
                        $this->safe($trx->recorder?->name),
                        $trx->reversalOf?->reference_number,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Cegah CSV injection: sel yang diawali = + - @ dibaca Excel sebagai rumus. */
    private function safe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)
            ? "'".$value
            : $value;
    }
}
