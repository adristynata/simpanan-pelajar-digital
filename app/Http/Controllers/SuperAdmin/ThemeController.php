<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreThemeRequest;
use App\Http\Requests\SuperAdmin\UpdateThemeRequest;
use App\Models\Theme;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ThemeController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Theme::class);

        $themes = Theme::query()->orderBy('name')->get();

        return view('super-admin.themes.index', ['themes' => $themes]);
    }

    public function store(StoreThemeRequest $request): RedirectResponse
    {
        $this->authorize('create', Theme::class);

        $data = $request->validated();
        unset($data['image']);
        $data['image_path'] = $request->hasFile('image')
            ? $request->file('image')->store('themes', 'public')
            : null;
        $data['config'] = !empty($data['config']) ? json_decode($data['config'], true) : null;
        $data['is_active'] = $request->boolean('is_active', true);
        $data['is_default'] = $request->boolean('is_default');

        $theme = DB::transaction(function () use ($data) {
            $theme = Theme::query()->create($data);

            if ($theme->is_default) {
                Theme::query()->whereKeyNot($theme->id)->update(['is_default' => false]);
            }

            $this->audit->log(
                'theme.created',
                $theme,
                newValues: $theme->only(['id', 'name', 'slug', 'is_active', 'is_default']),
            );

            return $theme;
        });

        return redirect()
            ->route('super-admin.themes.index')
            ->with('status', "Tema {$theme->name} berhasil dibuat.");
    }

    public function update(UpdateThemeRequest $request, Theme $theme): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $theme);

        $data = $request->validated();
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('themes', 'public');
        }
        $data['config'] = !empty($data['config']) ? json_decode($data['config'], true) : null;
        $data['is_active'] = $request->boolean('is_active');
        $data['is_default'] = $request->boolean('is_default');

        DB::transaction(function () use ($data, $theme) {
            $old = $theme->only(['name', 'slug', 'is_active', 'is_default']);

            $theme->update($data);

            if ($theme->is_default) {
                Theme::query()->whereKeyNot($theme->id)->update(['is_default' => false]);
            }

            $this->audit->log(
                'theme.updated',
                $theme,
                oldValues: $old,
                newValues: $theme->only(['name', 'slug', 'is_active', 'is_default']),
            );
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => "Tema {$theme->name} diperbarui.", 'theme' => $theme->fresh()]);
        }

        return redirect()
            ->route('super-admin.themes.index')
            ->with('status', "Tema {$theme->name} diperbarui.");
    }

    public function setDefault(Request $request, Theme $theme): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $theme);

        DB::transaction(function () use ($theme) {
            Theme::query()->whereKeyNot($theme->id)->update(['is_default' => false]);
            $theme->update(['is_default' => true, 'is_active' => true]);

            $this->audit->log('theme.default', $theme, newValues: ['is_default' => true]);
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => "{$theme->name} sekarang jadi tema default.", 'is_default' => true]);
        }

        return redirect()
            ->route('super-admin.themes.index')
            ->with('status', "{$theme->name} sekarang jadi tema default.");
    }

    public function destroy(Request $request, Theme $theme): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $theme);

        abort_if($theme->is_default, 422, 'Tema default tidak bisa dihapus. Jadikan tema lain default dulu.');

        DB::transaction(function () use ($theme) {
            $theme->delete();
            $this->audit->log('theme.deleted', null, oldValues: ['name' => $theme->name, 'slug' => $theme->slug]);
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Tema dihapus.']);
        }

        return redirect()
            ->route('super-admin.themes.index')
            ->with('status', 'Tema dihapus.');
    }
}