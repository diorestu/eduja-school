<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ClassSchedule;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingJournal;
use App\Services\SchoolContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicKbmController extends Controller
{
    public function subjects(SchoolContext $schoolContext)
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        return view('pages.akademik.subjects', [
            'title' => 'Mata Pelajaran',
            'subjects' => $subjects,
        ]);
    }

    public function storeSubject(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:120', Rule::unique('subjects', 'name')->where('school_id', $schoolId)],
        ]);

        Subject::create([
            'school_id' => $schoolId,
            'code' => $validated['code'] ? strtoupper(trim($validated['code'])) : null,
            'name' => trim($validated['name']),
            'is_active' => true,
        ]);

        return back()->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function destroySubject(Subject $subject, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        abort_unless((int) $subject->school_id === $schoolId, 404);
        $subject->delete();

        return back()->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    public function schedules(Request $request, SchoolContext $schoolContext)
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $classes = SchoolClass::where('school_id', $schoolId)->with('academicYear')->orderBy('name')->get();
        $subjects = Subject::where('school_id', $schoolId)->where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::where('school_id', $schoolId)->where('status', 'active')->where('is_active', true)->orderBy('name')->get();
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();

        $selectedClassId = $request->integer('school_class_id') ?: null;

        $schedules = ClassSchedule::where('school_id', $schoolId)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->when($selectedClassId, fn ($q) => $q->where('school_class_id', $selectedClassId))
            ->with(['schoolClass', 'subject', 'teacher'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return view('pages.akademik.schedules', [
            'title' => 'Jadwal Pelajaran',
            'classes' => $classes,
            'subjects' => $subjects,
            'teachers' => $teachers,
            'activeYear' => $activeYear,
            'selectedClassId' => $selectedClassId,
            'schedules' => $schedules,
            'days' => ClassSchedule::DAYS,
        ]);
    }

    public function storeSchedule(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();
        if (! $activeYear) {
            return back()->withErrors(['school_class_id' => 'Aktifkan tahun ajaran terlebih dahulu sebelum membuat jadwal.']);
        }

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('school_id', $schoolId)],
            'day_of_week' => ['required', 'integer', Rule::in(array_keys(ClassSchedule::DAYS))],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:60'],
        ]);

        ClassSchedule::create([
            ...$validated,
            'school_id' => $schoolId,
            'academic_year_id' => $activeYear->id,
        ]);

        return back()->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function destroySchedule(ClassSchedule $schedule, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        abort_unless((int) $schedule->school_id === $schoolId, 404);
        $schedule->delete();

        return back()->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }

    public function journals(SchoolContext $schoolContext)
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();

        return view('pages.akademik.journals', [
            'title' => 'Jurnal Mengajar',
            'activeYear' => $activeYear,
            'classes' => SchoolClass::where('school_id', $schoolId)->orderBy('name')->get(),
            'subjects' => Subject::where('school_id', $schoolId)->where('is_active', true)->orderBy('name')->get(),
            'teachers' => Teacher::where('school_id', $schoolId)->where('status', 'active')->where('is_active', true)->orderBy('name')->get(),
            'journals' => TeachingJournal::where('school_id', $schoolId)
                ->with(['schoolClass', 'subject', 'teacher'])
                ->latest('journal_date')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function storeJournal(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();
        if (! $activeYear) {
            return back()->withErrors(['topic' => 'Aktifkan tahun ajaran terlebih dahulu sebelum mengisi jurnal mengajar.']);
        }

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'teacher_id' => ['nullable', 'integer', Rule::exists('teachers', 'id')->where('school_id', $schoolId)],
            'journal_date' => ['required', 'date'],
            'topic' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'present_count' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);

        TeachingJournal::create([
            ...$validated,
            'school_id' => $schoolId,
            'academic_year_id' => $activeYear->id,
        ]);

        return back()->with('success', 'Jurnal mengajar berhasil disimpan.');
    }

    public function grades(Request $request, SchoolContext $schoolContext)
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();
        $classes = SchoolClass::where('school_id', $schoolId)->orderBy('name')->get();
        $subjects = Subject::where('school_id', $schoolId)->where('is_active', true)->orderBy('name')->get();

        $selectedClassId = $request->integer('school_class_id') ?: null;
        $selectedSubjectId = $request->integer('subject_id') ?: null;
        $selectedType = in_array($request->string('assessment_type')->toString(), StudentGrade::ASSESSMENT_TYPES, true)
            ? $request->string('assessment_type')->toString()
            : 'UH';

        $students = collect();
        $existingGrades = collect();

        if ($selectedClassId && $selectedSubjectId && $activeYear) {
            abort_unless(SchoolClass::where('school_id', $schoolId)->whereKey($selectedClassId)->exists(), 404);
            abort_unless(Subject::where('school_id', $schoolId)->whereKey($selectedSubjectId)->exists(), 404);

            $students = Student::where('school_id', $schoolId)
                ->where('status', 'active')
                ->where('is_active', true)
                ->whereHas('schoolClasses', fn ($q) => $q->where('school_classes.id', $selectedClassId)->where('school_classes.school_id', $schoolId))
                ->orderBy('name')
                ->get();

            $existingGrades = StudentGrade::where('school_id', $schoolId)
                ->where('academic_year_id', $activeYear->id)
                ->where('school_class_id', $selectedClassId)
                ->where('subject_id', $selectedSubjectId)
                ->where('assessment_type', $selectedType)
                ->get()
                ->keyBy('student_id');
        }

        return view('pages.akademik.grades', [
            'title' => 'Nilai & Rapor',
            'activeYear' => $activeYear,
            'classes' => $classes,
            'subjects' => $subjects,
            'assessmentTypes' => StudentGrade::ASSESSMENT_TYPES,
            'selectedClassId' => $selectedClassId,
            'selectedSubjectId' => $selectedSubjectId,
            'selectedType' => $selectedType,
            'students' => $students,
            'existingGrades' => $existingGrades,
        ]);
    }

    public function storeGrades(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();
        if (! $activeYear) {
            return back()->withErrors(['scores' => 'Aktifkan tahun ajaran terlebih dahulu sebelum menyimpan nilai.']);
        }

        $validated = $request->validate([
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'assessment_type' => ['required', Rule::in(StudentGrade::ASSESSMENT_TYPES)],
            'scores' => ['required', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:255'],
        ]);

        $validStudentIds = Student::where('school_id', $schoolId)
            ->whereHas('schoolClasses', fn ($q) => $q->where('school_classes.id', $validated['school_class_id']))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        DB::transaction(function () use ($validated, $schoolId, $activeYear, $validStudentIds): void {
            foreach ($validated['scores'] as $studentId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }
                if (! in_array((int) $studentId, $validStudentIds, true)) {
                    continue;
                }

                StudentGrade::updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'academic_year_id' => $activeYear->id,
                        'school_class_id' => $validated['school_class_id'],
                        'subject_id' => $validated['subject_id'],
                        'student_id' => (int) $studentId,
                        'assessment_type' => $validated['assessment_type'],
                    ],
                    [
                        'score' => (float) $score,
                        'notes' => $validated['notes'][$studentId] ?? null,
                    ],
                );
            }
        });

        return back()->with('success', 'Nilai murid berhasil disimpan.');
    }

    public function reportCard(Student $student, SchoolContext $schoolContext)
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        abort_unless((int) $student->school_id === $schoolId, 404);

        $school = School::findOrFail($schoolId);
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();

        $grades = StudentGrade::where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))
            ->with('subject')
            ->get()
            ->groupBy('subject_id');

        $rows = $grades->map(function ($items) {
            $byType = $items->keyBy('assessment_type');
            $average = round((float) $items->avg('score'), 2);

            return [
                'subject' => $items->first()?->subject?->name ?? '—',
                'tugas' => $byType->get('Tugas')?->score,
                'uh' => $byType->get('UH')?->score,
                'uts' => $byType->get('UTS')?->score,
                'uas' => $byType->get('UAS')?->score,
                'average' => $average,
            ];
        })->sortBy('subject')->values();

        return view('pages.akademik.report-card', [
            'title' => 'Rapor · '.$student->name,
            'school' => $school,
            'student' => $student->load('schoolClasses'),
            'activeYear' => $activeYear,
            'rows' => $rows,
        ]);
    }
}
