<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\UpdateTenantThemeRequest;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TenantThemeController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function update(UpdateTenantThemeRequest $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        $newThemeId = $request->filled('theme_id') ? $request->integer('theme_id') : null;
        $eventDate = $newThemeId !== null && $request->filled('event_date')
            ? $request->date('event_date')
            : null;

        DB::transaction(function () use ($tenant, $newThemeId, $eventDate) {
            $old = ['theme_id' => $tenant->theme_id, 'event_date' => $tenant->event_date?->toDateString()];

            $tenant->update([
                'theme_id' => $newThemeId,
                'event_date' => $eventDate,
            ]);

            $this->audit->log(
                'tenant.theme_changed',
                $tenant,
                oldValues: $old,
                newValues: [
                    'theme_id' => $tenant->theme_id,
                    'event_date' => $tenant->event_date?->toDateString(),
                ],
                tenantId: $tenant->id,
            );
        });

        return redirect()
            ->route('dashboard')
            ->with('status', 'Tema aplikasi siswa diperbarui. Tema event berlaku 7 hari sebelum hari H sampai hari H.');
    }
}