<?php

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

function setupKbmSchool(): array
{
    $school = School::create(['name' => 'SMA KBM Test', 'status' => 'active', 'is_active' => true]);
    $user = User::factory()->create(['role' => 'kepsek', 'onboarding_status' => 'active']);
    $school->roles()->create(['user_id' => $user->id, 'role' => 'kepsek', 'is_active' => true, 'membership_status' => 'active']);
    $year = AcademicYear::create([
        'school_id' => $school->id,
        'year' => '2026/2027',
        'semester' => 'Ganjil',
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-31',
        'is_active' => true,
    ]);
    $class = SchoolClass::create(['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Kelas X-A', 'grade' => 10]);
    $teacher = Teacher::create(['school_id' => $school->id, 'name' => 'Guru Matematika', 'role_type' => 'Guru', 'status' => 'active', 'is_active' => true]);
    $student = Student::create(['school_id' => $school->id, 'nis' => '10001', 'name' => 'Budi Santoso', 'gender' => 'L', 'status' => 'active', 'is_active' => true]);
    $class->students()->attach($student->id);

    return [$school, $user, $year, $class, $teacher, $student];
}

it('supports forgot password and password reset flow', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'reset@example.test', 'password' => Hash::make('oldpass123')]);

    $this->get(route('password.request'))->assertOk()->assertSee('Kirim tautan reset');
    $this->post(route('password.email'), ['email' => 'reset@example.test'])->assertSessionHas('status');

    $token = Password::createToken($user);
    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpass123',
        'password_confirmation' => 'newpass123',
    ])->assertRedirect('/signin')->assertSessionHas('success');

    expect(Hash::check('newpass123', $user->fresh()->password))->toBeTrue();
});

it('manages subjects, schedules, teaching journals, grades, and report card inside active school', function () {
    [$school, $user, $year, $class, $teacher, $student] = setupKbmSchool();

    $this->actingAs($user)->withSession(['active_school_id' => $school->id]);

    $this->post(route('academic.subjects.store'), ['code' => 'mtk', 'name' => 'Matematika'])
        ->assertRedirect();
    $subject = Subject::where('school_id', $school->id)->where('name', 'Matematika')->firstOrFail();
    expect($subject->code)->toBe('MTK');

    $this->post(route('academic.schedules.store'), [
        'school_class_id' => $class->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'day_of_week' => 1,
        'start_time' => '07:00',
        'end_time' => '08:30',
        'room' => 'R.101',
    ])->assertRedirect();

    $this->post(route('academic.journals.store'), [
        'school_class_id' => $class->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'journal_date' => '2026-07-10',
        'topic' => 'Persamaan Linear',
        'present_count' => 28,
    ])->assertRedirect();

    $this->post(route('academic.grades.store'), [
        'school_class_id' => $class->id,
        'subject_id' => $subject->id,
        'assessment_type' => 'UH',
        'scores' => [$student->id => 88.5],
        'notes' => [$student->id => 'Bagus'],
    ])->assertRedirect();

    $this->get(route('academic.report-card', $student))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('Matematika')
        ->assertSee('88.5');
});

it('imports and exports students, teachers, attendance, and finance CSV scoped to active school', function () {
    [$school, $user, $year, $class, $teacher, $student] = setupKbmSchool();
    StudentAttendance::create([
        'school_id' => $school->id,
        'student_id' => $student->id,
        'school_class_id' => $class->id,
        'attendance_date' => '2026-07-10',
        'status' => 'H',
    ]);

    $this->actingAs($user)->withSession(['active_school_id' => $school->id]);

    $studentCsv = UploadedFile::fake()->createWithContent(
        'students.csv',
        "nis,nisn,name,gender,class_name,phone,parent_name,parent_phone,generation\n10002,0091234502,Siti Aminah,P,Kelas X-A,081234,Rahman,081235,2026\n10001,0091234501,Duplikat,L,Kelas X-A,,,,2026\n",
    );
    $this->post(route('data.students.import'), ['file' => $studentCsv])->assertSessionHas('success');
    expect(Student::where('school_id', $school->id)->where('nis', '10002')->exists())->toBeTrue();

    $teacherCsv = UploadedFile::fake()->createWithContent(
        'teachers.csv',
        "nuptk,nip,name,role_type,staff_type,phone\n9999,8888,Guru Baru,Guru,PNS,081299\n",
    );
    $this->post(route('data.teachers.import'), ['file' => $teacherCsv])->assertSessionHas('success');
    expect(Teacher::where('school_id', $school->id)->where('name', 'Guru Baru')->exists())->toBeTrue();

    $this->get(route('data.students.export'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $this->get(route('data.teachers.export'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $this->get(route('data.attendance.export'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $this->get(route('data.finance.export'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});
