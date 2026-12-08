<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreStudentRequest;
use App\Http\Requests\Tenant\UpdateStudentRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private readonly StudentService $students) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Student::class);

        $students = Student::query()
            ->with('schoolClass:id,name')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%' . $request->string('q')->trim() . '%';
                $query->where(fn ($w) => $w->where('nis', 'like', $term)
                    ->orWhere('full_name', 'like', $term));
            })
            ->when($request->filled('school_class_id'), fn ($query) =>
                $query->where('school_class_id', $request->integer('school_class_id')))
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.students.index', [
            'students' => $students,
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Student::class);

        return view('tenant.students.create');
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $this->authorize('create', Student::class);

        $data = $request->validated();
        $data['school_class_id'] = $this->resolveSchoolClass($data)->id;
        unset($data['class_name'], $data['academic_year']);

        [$student, $password] = $this->students->create($data);

        return redirect()
            ->route('tenant.students.index')
            ->with('status', "Siswa {$student->full_name} berhasil ditambahkan.")
            ->with('new_credentials', [
                'name' => $student->full_name,
                'nis' => $student->nis,
                'password' => $password,
            ]);
    }

    public function edit(Student $student): View
    {
        $this->authorize('update', $student);

        return view('tenant.students.edit', [
            'student' => $student,
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $this->authorize('update', $student);

        $data = $request->validated();
        $data['school_class_id'] = $this->resolveSchoolClass($data)->id;
        unset($data['class_name'], $data['academic_year']);
        $data['is_active'] = $request->boolean('is_active');

        $this->students->update($student, $data);

        return redirect()
            ->route('tenant.students.index')
            ->with('status', "Data siswa {$student->full_name} diperbarui.");
    }

    public function resetCredentials(Student $student): RedirectResponse
    {
        $this->authorize('update', $student);

        $password = $this->students->resetCredentials($student);

        return redirect()
            ->route('tenant.students.index')
            ->with('status', "Password {$student->full_name} berhasil direset.")
            ->with('new_credentials', [
                'name' => $student->full_name,
                'nis' => $student->nis,
                'password' => $password,
            ]);
    }

    private function resolveSchoolClass(array $data): SchoolClass
    {
        return SchoolClass::query()->firstOrCreate([
            'name' => $data['class_name'],
            'academic_year' => $data['academic_year'],
        ]);
    }
}