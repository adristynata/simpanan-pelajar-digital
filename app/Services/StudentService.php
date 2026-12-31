<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\SavingsAccount;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudentService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly TokenService $tokens,
    ) {}

    /**
     * Buat siswa + akun login + rekening tabungan dalam satu transaksi.
     * Mengembalikan [Student, password sementara]. Password hanya ditampilkan sekali.
     */
    public function create(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $password = $this->generatePassword();

            $user = new User([
                'name' => $data['full_name'],
                'username' => $data['nis'],
                'password' => $password,          // di-hash oleh cast 'hashed'
                'is_active' => true,
            ]);
            $user->forceFill([
                'tenant_id' => auth()->user()->tenant_id,
                'role' => Role::Student,
            ])->save();

            $student = new Student($data);
            $student->forceFill(['user_id' => $user->id, 'is_active' => true])->save();

            $account = new SavingsAccount();
            $account->forceFill([
                'tenant_id' => $student->tenant_id,
                'student_id' => $student->id,
                'account_number' => sprintf('%03d%06d', $student->tenant_id, $student->id),
                'balance' => 0,
            ])->save();

            $this->audit->log(
                'student.created',
                $student,
                newValues: [
                    'nis' => $student->nis,
                    'full_name' => $student->full_name,
                    'school_class_id' => $student->school_class_id,
                ],
                tenantId: $student->tenant_id,
            );

            return [$student, $password];
        });
    }

    public function update(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data) {
            $old = $student->only(['full_name', 'school_class_id', 'is_active']);

            $student->update($data);

            if ($student->user) {
                $student->user->forceFill([
                    'name' => $student->full_name,
                    'is_active' => $student->is_active,
                ])->save();

                // Akun nonaktif tidak boleh punya sesi APK yang masih hidup.
                if (! $student->is_active) {
                    $revoked = $this->tokens->revokeAllForUser($student->user);

                    $this->audit->log(
                        'student.tokens_revoked',
                        $student,
                        metadata: ['revoked_tokens' => $revoked, 'reason' => 'student_deactivated'],
                        tenantId: $student->tenant_id,
                    );
                }
            }

            $this->audit->log(
                'student.updated',
                $student,
                oldValues: $old,
                newValues: $student->only(['full_name', 'school_class_id', 'is_active']),
                tenantId: $student->tenant_id,
            );

            return $student;
        });
    }

    /**
     * Reset password siswa. Mengembalikan password baru (ditampilkan sekali).
     */
    public function resetCredentials(Student $student): string
    {
        return DB::transaction(function () use ($student) {
            $password = $this->generatePassword();

            $student->user->forceFill(['password' => $password])->save();
            $student->user->tokens()->delete();   // cabut semua sesi APK siswa

            $this->audit->log(
                'student.credentials_reset',
                $student,
                tenantId: $student->tenant_id,
            );

            return $password;
        });
    }

    private function generatePassword(): string
    {
        return Str::password(10, letters: true, numbers: true, symbols: false, spaces: false);
    }
}