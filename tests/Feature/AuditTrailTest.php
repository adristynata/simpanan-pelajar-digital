<?php

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('audit service masks sensitive fields before saving', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->adminTenant($tenant)->create();

    $log = app(AuditService::class)->log(
        event: 'student.created',
        auditable: $admin,
        oldValues: ['phone' => '081234567890'],
        newValues: [
            'name' => 'Budi Santoso',
            'password' => 'Rahasia123!',
            'parent_phone' => '089876543210',
            'token' => 'secret-token-xyz',
        ],
        tenantId: $tenant->id,
        actor: $admin,
    );

    expect($log->old_values['phone'])->not->toBe('081234567890')
        ->and($log->old_values['phone'])->toStartWith('08')
        ->and($log->old_values['phone'])->toEndWith('90')
        ->and($log->new_values['password'])->toBe('[REDACTED]')
        ->and($log->new_values['token'])->toBe('[REDACTED]')
        ->and($log->new_values['parent_phone'])->not->toBe('089876543210')
        ->and($log->new_values['name'])->toBe('Budi Santoso');
});

test('audit logs table rejects update and delete at both model and database trigger levels', function () {
    $superAdmin = User::factory()->superAdmin()->create();

    $log = app(AuditService::class)->log('system.check', actor: $superAdmin);

    expect(fn () => $log->update(['event' => 'tampered']))->toThrow(RuntimeException::class);
    expect(fn () => $log->delete())->toThrow(RuntimeException::class);

    expect(fn () => DB::table('audit_logs')->where('id', $log->id)->update(['event' => 'tampered']))
        ->toThrow(QueryException::class);

    expect(fn () => DB::table('audit_logs')->where('id', $log->id)->delete())
        ->toThrow(QueryException::class);

    expect(AuditLog::query()->find($log->id)?->event)->toBe('system.check');
});

test('authentication events are recorded in audit logs', function () {
    $superAdmin = User::factory()->superAdmin()->create([
        'email' => 'audit-admin@simpel.test',
        'password' => Hash::make('ValidPass123!'),
    ]);

    $this->post('/login', [
        'email' => $superAdmin->email,
        'password' => 'WrongPass!',
    ])->assertSessionHasErrors('email');

    $this->post('/login', [
        'email' => $superAdmin->email,
        'password' => 'ValidPass123!',
    ])->assertRedirect('/dashboard');

    $this->post('/logout')->assertRedirect('/');

    expect(AuditLog::query()->where('event', 'auth.login.failed')->count())->toBe(1)
        ->and(AuditLog::query()->where('event', 'auth.login.success')->where('actor_id', $superAdmin->id)->count())->toBe(1)
        ->and(AuditLog::query()->where('event', 'auth.logout')->where('actor_id', $superAdmin->id)->count())->toBe(1);
});
