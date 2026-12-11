<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\SchoolLevel;
use App\Enums\TransactionType;
use App\Models\SavingsAccount;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DummyDataSeeder extends Seeder
{
    private const FIRST_NAMES = [
        'Ahmad', 'Budi', 'Citra', 'Dewi', 'Eko', 'Fajar', 'Galih', 'Hani',
        'Irfan', 'Joko', 'Kirana', 'Lukman', 'Maya', 'Nanda', 'Oscar', 'Putri',
        'Qori', 'Rizki', 'Sari', 'Tono', 'Umar', 'Vina', 'Wahyu', 'Yuni', 'Zainal',
        'Andi', 'Bella', 'Cahyo', 'Dina', 'Firman',
    ];

    private const LAST_NAMES = [
        'Pratama', 'Saputra', 'Wulandari', 'Hidayat', 'Nugroho', 'Lestari',
        'Susanto', 'Ramadhani', 'Kusuma', 'Wibowo', 'Pangestu', 'Utami',
        'Firmansyah', 'Anggraini', 'Mahendra', 'Safitri', 'Wicaksono', 'Handayani',
    ];

    private const DEPOSIT_NOTES = [
        'Tabungan rutin mingguan',
        'Uang jajan sisa',
        'Hadiah ulang tahun',
        'THR Lebaran',
        'Uangrapat OSIS',
        null, null, null,
    ];

    private const WITHDRAWAL_NOTES = [
        'Jajan mingguan',
        'Beli alat tulis',
        'Bayar uang kas',
        'Traktir teman',
        'Beli snack',
        null, null,
    ];

    public function run(): void
    {
        $banks = [
            ['name' => 'SD Negeri 1 Harapan Jaya', 'level' => SchoolLevel::SD, 'prefix' => '1'],
            ['name' => 'SMP Negeri 3 Cendekia', 'level' => SchoolLevel::SMP, 'prefix' => '2'],
            ['name' => 'SMA Negeri 2 Bangsa', 'level' => SchoolLevel::SMA, 'prefix' => '3'],
        ];

        foreach ($banks as $bank) {
            $this->seedBank($bank);
        }

        $this->command?->info('Dummy data seeded: 3 banks, 3 admins, 36 students, ~720 transactions.');
    }

    private function seedBank(array $bank): void
    {
        $tenant = Tenant::query()->firstOrCreate(
            ['name' => $bank['name']],
            [
                'school_code' => strtoupper(Str::random(8)),
                'npsn' => (string) fake()->unique()->numberBetween(10000000, 99999999),
                'level' => $bank['level'],
                'address' => fake()->address(),
                'is_active' => true,
            ]
        );

        TenantContext::runFor($tenant->id, function () use ($tenant, $bank): void {
            $admin = $this->createAdmin($tenant);
            $classes = $this->createClasses($tenant, $bank['level']);
            $students = $this->createStudents($tenant, $admin, $classes, $bank['prefix']);

            $this->command?->info("  {$tenant->name}: 1 admin, ".count($students).' students');
        });
    }

    private function createAdmin(Tenant $tenant): User
    {
        return User::query()->firstOrCreate(
            ['email' => 'admin.'.Str::slug($tenant->name).'@simpel.test'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Admin '.preg_replace('/^(SD|SMP|SMA)\s*/', '', $tenant->name),
                'username' => 'ADMIN'.strtoupper(Str::random(6)),
                'role' => Role::AdminTenant,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
    }

    private function createClasses(Tenant $tenant, SchoolLevel $level): array
    {
        $gradeLevels = match ($level) {
            SchoolLevel::SD => ['1', '2', '3', '4', '5', '6'],
            SchoolLevel::SMP => ['7', '8', '9'],
            SchoolLevel::SMA, SchoolLevel::SMK => ['10', '11', '12'],
            default => ['1', '2', '3'],
        };

        $sections = ['A', 'B', 'C'];
        $classes = [];

        foreach ($gradeLevels as $grade) {
            foreach ($sections as $section) {
                $classes[] = SchoolClass::query()->firstOrCreate(
                    ['name' => "{$grade}{$section}", 'tenant_id' => $tenant->id],
                    ['academic_year' => '2026/2027']
                );
            }
        }

        return $classes;
    }

    private function createStudents(Tenant $tenant, User $admin, array $classes, string $prefix): array
    {
        $students = [];
        $studentsPerClass = 4;

        foreach ($classes as $class) {
            for ($i = 0; $i < $studentsPerClass; $i++) {
                $firstName = fake()->randomElement(self::FIRST_NAMES);
                $lastName = fake()->randomElement(self::LAST_NAMES);
                $fullName = "{$firstName} {$lastName}";
                $nis = $prefix.str_pad((string) fake()->unique()->numberBetween(1, 999999999), 9, '0', STR_PAD_LEFT);

                $user = User::query()->firstOrCreate(
                    ['username' => $nis],
                    [
                        'tenant_id' => $tenant->id,
                        'name' => $fullName,
                        'email' => "siswa.{$nis}@simpel.test",
                        'role' => Role::Student,
                        'password' => Hash::make('password'),
                        'email_verified_at' => now(),
                        'is_active' => true,
                    ]
                );

                $student = Student::query()->firstOrCreate(
                    ['nis' => $nis],
                    [
                        'user_id' => $user->id,
                        'school_class_id' => $class->id,
                        'full_name' => $fullName,
                        'nisn' => fake()->numerify('############'),
                        'phone' => fake()->phoneNumber(),
                        'parent_name' => fake()->name(),
                        'parent_phone' => fake()->phoneNumber(),
                        'address' => fake()->address(),
                        'is_active' => true,
                    ]
                );

                $accountNumber = str_pad((string) $tenant->id, 3, '0', STR_PAD_LEFT)
                    .str_pad((string) $student->id, 6, '0', STR_PAD_LEFT);

                $account = SavingsAccount::query()->firstOrCreate(
                    ['student_id' => $student->id],
                    [
                        'tenant_id' => $tenant->id,
                        'account_number' => $accountNumber,
                        'balance' => '0.00',
                        'current_streak' => 0,
                        'longest_streak' => 0,
                        'last_deposit_week' => null,
                    ]
                );

                $students[] = ['student' => $student, 'account' => $account];

                $this->createTransactions($student, $account, $admin, $tenant->id);
            }
        }

        return $students;
    }

    private function createTransactions(Student $student, SavingsAccount $account, User $admin, int $tenantId): void
    {
        $transactionCount = fake()->numberBetween(20, 30);
        $balance = 0.0;
        $currentStreak = 0;
        $longestStreak = 0;
        $lastDepositWeek = null;

        $baseDate = now()->subMonths(3);

        for ($i = 0; $i < $transactionCount; $i++) {
            $transactedAt = $baseDate->copy()->addDays($i)->addHours(fake()->numberBetween(7, 14))->addMinutes(fake()->numberBetween(0, 59));

            $isDeposit = fake()->boolean(65);
            $type = $isDeposit ? TransactionType::Deposit : TransactionType::Withdrawal;

            if ($isDeposit) {
                $amount = (float) fake()->randomElement([5000, 10000, 15000, 20000, 25000, 50000]);
                $notes = fake()->randomElement(self::DEPOSIT_NOTES);

                $balanceBefore = number_format($balance, 2, '.', '');
                $balance = bcadd($balanceBefore, (string) $amount, 2);
                $balanceAfter = number_format($balance, 2, '.', '');

                $currentWeek = $transactedAt->format('Y-W');
                if ($lastDepositWeek !== $currentWeek) {
                    $currentStreak++;
                    $longestStreak = max($longestStreak, $currentStreak);
                    $lastDepositWeek = $currentWeek;
                }
            } else {
                if ($balance <= 0) {
                    continue;
                }
                $maxWithdraw = min($balance, 50000);
                $amount = (float) fake()->randomElement(array_filter([5000, 10000, 15000, 20000], fn ($v) => $v <= $maxWithdraw));
                if ($amount === 0) {
                    $amount = 5000;
                }
                $notes = fake()->randomElement(self::WITHDRAWAL_NOTES);

                $balanceBefore = number_format($balance, 2, '.', '');
                $balance = bcsub($balanceBefore, (string) $amount, 2);
                $balanceAfter = number_format($balance, 2, '.', '');
            }

            $referenceNumber = 'TRX-'.$transactedAt->format('YmdHis').'-'.strtoupper(Str::random(6));

            Transaction::query()->create([
                'tenant_id' => $tenantId,
                'savings_account_id' => $account->id,
                'student_id' => $student->id,
                'recorded_by' => $admin->id,
                'reference_number' => $referenceNumber,
                'idempotency_key' => null,
                'type' => $type,
                'amount' => number_format($amount, 2, '.', ''),
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'notes' => $notes,
                'transacted_at' => $transactedAt,
            ]);
        }

        $account->update([
            'balance' => number_format($balance, 2, '.', ''),
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'last_deposit_week' => $lastDepositWeek,
        ]);
    }
}
