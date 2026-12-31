<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreSchoolClassRequest;
use App\Http\Requests\Tenant\UpdateSchoolClassRequest;
use App\Models\SchoolClass;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SchoolClass::class);

        $classes = SchoolClass::query()
            ->withCount('students')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where('name', 'like', $term);
            })
            ->orderBy('academic_year', 'desc')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('tenant.classes.index', [
            'classes' => $classes,
            'academicYears' => SchoolClass::query()
                ->select('academic_year')
                ->distinct()
                ->orderByDesc('academic_year')
                ->pluck('academic_year'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', SchoolClass::class);

        return view('tenant.classes.create');
    }

    public function store(StoreSchoolClassRequest $request): RedirectResponse
    {
        $this->authorize('create', SchoolClass::class);

        $data = $request->validated();

        $class = DB::transaction(function () use ($data) {
            $class = SchoolClass::query()->create($data);

            $this->audit->log(
                'class.created',
                $class,
                newValues: $class->only(['name', 'grade_level', 'academic_year']),
                tenantId: (int) $class->tenant_id,
            );

            return $class;
        });

        return redirect()
            ->route('tenant.classes.index')
            ->with('status', "Kelas {$class->name} berhasil dibuat.");
    }

    public function edit(SchoolClass $class): View
    {
        $this->authorize('update', $class);

        return view('tenant.classes.edit', [
            'class' => $class,
        ]);
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $class): RedirectResponse
    {
        $this->authorize('update', $class);

        $data = $request->validated();

        DB::transaction(function () use ($class, $data) {
            $old = $class->only(['name', 'grade_level', 'academic_year']);

            $class->update($data);

            $this->audit->log(
                'class.updated',
                $class,
                oldValues: $old,
                newValues: $class->only(['name', 'grade_level', 'academic_year']),
                tenantId: (int) $class->tenant_id,
            );
        });

        return redirect()
            ->route('tenant.classes.index')
            ->with('status', "Kelas {$class->name} diperbarui.");
    }

    public function destroy(SchoolClass $class): RedirectResponse
    {
        $this->authorize('delete', $class);

        if ($class->students()->exists()) {
            return redirect()
                ->route('tenant.classes.index')
                ->withErrors(['class' => 'Kelas masih memiliki siswa. Pindahkan siswa dulu sebelum menghapus.']);
        }

        DB::transaction(function () use ($class) {
            $snapshot = $class->only(['name', 'grade_level', 'academic_year']);

            $class->delete();

            $this->audit->log(
                'class.deleted',
                null,
                oldValues: $snapshot,
                tenantId: (int) auth()->user()->tenant_id,
            );
        });

        return redirect()
            ->route('tenant.classes.index')
            ->with('status', 'Kelas dihapus.');
    }
}
