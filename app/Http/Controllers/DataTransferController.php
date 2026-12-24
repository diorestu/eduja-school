<?php

namespace App\Http\Controllers;

use App\Models\ClassStudent;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Teacher;
use App\Models\Transaction;
use App\Services\SchoolContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataTransferController extends Controller
{
    public function exportStudents(SchoolContext $schoolContext): StreamedResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $students = Student::where('school_id', $schoolId)
            ->with('schoolClasses')
            ->orderBy('name')
            ->get();

        return $this->streamCsv('data-murid.csv', [
            'NIS', 'NISN', 'Nama', 'Jenis Kelamin', 'Kelas', 'No HP', 'Nama Orang Tua', 'No HP Orang Tua', 'Angkatan', 'Status',
        ], $students->map(fn (Student $s) => [
            $s->nis,
            $s->nisn,
            $s->name,
            $s->gender,
            $s->schoolClasses->first()?->name ?? '',
            $s->phone,
            $s->parent_name,
            $s->parent_phone,
            $s->generation,
            $s->status,
        ])->all());
    }

    public function studentTemplate(): StreamedResponse
    {
        return $this->streamCsv('template-impor-murid.csv', [
            'nis', 'nisn', 'name', 'gender', 'class_name', 'phone', 'parent_name', 'parent_phone', 'generation',
        ], [
            ['10099', '0091234599', 'Contoh Murid Baru', 'L', 'Kelas X-A', '081234567890', 'Nama Orang Tua', '081298765432', '2026'],
        ]);
    }

    public function importStudents(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $rows = $this->readCsvRows($request->file('file')->getRealPath());
        if (empty($rows)) {
            return back()->withErrors(['file' => 'File CSV kosong atau format header tidak valid.']);
        }

        $classesByName = SchoolClass::where('school_id', $schoolId)
            ->get(['id', 'name'])
            ->keyBy(fn ($c) => strtolower(trim($c->name)));

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $schoolId, $classesByName, &$imported, &$skipped): void {
            foreach ($rows as $row) {
                $nis = trim((string) ($row['nis'] ?? ''));
                $name = trim((string) ($row['name'] ?? ''));
                $gender = strtoupper(trim((string) ($row['gender'] ?? '')));

                if ($nis === '' || $name === '' || ! in_array($gender, ['L', 'P'], true)) {
                    $skipped++;
                    continue;
                }

                $exists = Student::where('school_id', $schoolId)->where('nis', $nis)->exists();
                if ($exists) {
                    $skipped++;
                    continue;
                }

                $student = Student::create([
                    'school_id' => $schoolId,
                    'nis' => $nis,
                    'nisn' => filled($row['nisn'] ?? null) ? trim((string) $row['nisn']) : null,
                    'name' => $name,
                    'gender' => $gender,
                    'phone' => filled($row['phone'] ?? null) ? trim((string) $row['phone']) : null,
                    'parent_name' => filled($row['parent_name'] ?? null) ? trim((string) $row['parent_name']) : null,
                    'parent_phone' => filled($row['parent_phone'] ?? null) ? trim((string) $row['parent_phone']) : null,
                    'generation' => is_numeric($row['generation'] ?? null) ? (int) $row['generation'] : null,
                    'status' => 'active',
                    'is_active' => true,
                ]);

                $className = strtolower(trim((string) ($row['class_name'] ?? '')));
                if ($className !== '' && isset($classesByName[$className])) {
                    ClassStudent::firstOrCreate([
                        'student_id' => $student->id,
                        'school_class_id' => $classesByName[$className]->id,
                    ]);
                }

                $imported++;
            }
        });

        return back()->with('success', "Impor murid selesai: {$imported} berhasil ditambahkan, {$skipped} dilewati.");
    }

    public function exportTeachers(SchoolContext $schoolContext): StreamedResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $teachers = Teacher::where('school_id', $schoolId)->orderBy('name')->get();

        return $this->streamCsv('data-gtk.csv', [
            'NUPTK', 'NIP', 'Nama', 'Jabatan / Role', 'Jenis Kepegawaian', 'No HP', 'Status',
        ], $teachers->map(fn (Teacher $t) => [
            $t->nuptk,
            $t->nip,
            $t->name,
            $t->role_type,
            $t->staff_type,
            $t->phone,
            $t->status,
        ])->all());
    }

    public function teacherTemplate(): StreamedResponse
    {
        return $this->streamCsv('template-impor-gtk.csv', [
            'nuptk', 'nip', 'name', 'role_type', 'staff_type', 'phone',
        ], [
            ['1234567890123456', '199001012020011001', 'Contoh Guru Baru, S.Pd.', 'Guru', 'PNS', '081234567890'],
        ]);
    }

    public function importTeachers(Request $request, SchoolContext $schoolContext): RedirectResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $rows = $this->readCsvRows($request->file('file')->getRealPath());
        if (empty($rows)) {
            return back()->withErrors(['file' => 'File CSV kosong atau format header tidak valid.']);
        }

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $schoolId, &$imported, &$skipped): void {
            foreach ($rows as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                $roleType = trim((string) ($row['role_type'] ?? 'Guru'));
                $nip = filled($row['nip'] ?? null) ? trim((string) $row['nip']) : null;
                $nuptk = filled($row['nuptk'] ?? null) ? trim((string) $row['nuptk']) : null;

                if ($name === '') {
                    $skipped++;
                    continue;
                }

                if ($nip && Teacher::where('school_id', $schoolId)->where('nip', $nip)->exists()) {
                    $skipped++;
                    continue;
                }
                if ($nuptk && Teacher::where('school_id', $schoolId)->where('nuptk', $nuptk)->exists()) {
                    $skipped++;
                    continue;
                }

                Teacher::create([
                    'school_id' => $schoolId,
                    'nuptk' => $nuptk,
                    'nip' => $nip,
                    'name' => $name,
                    'role_type' => $roleType !== '' ? $roleType : 'Guru',
                    'staff_type' => filled($row['staff_type'] ?? null) ? trim((string) $row['staff_type']) : null,
                    'phone' => filled($row['phone'] ?? null) ? trim((string) $row['phone']) : null,
                    'status' => 'active',
                    'is_active' => true,
                ]);

                $imported++;
            }
        });

        return back()->with('success', "Impor GTK selesai: {$imported} berhasil ditambahkan, {$skipped} dilewati.");
    }

    public function exportAttendance(Request $request, SchoolContext $schoolContext): StreamedResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $rows = StudentAttendance::where('school_id', $schoolId)
            ->when($request->integer('school_class_id'), fn ($q, $id) => $q->where('school_class_id', $id))
            ->when($request->filled('month'), function ($q) use ($request) {
                $month = $request->string('month')->toString();
                if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                    $q->where('attendance_date', 'like', $month.'-%');
                }
            })
            ->with(['student:id,nis,name', 'schoolClass:id,name'])
            ->orderByDesc('attendance_date')
            ->get();

        return $this->streamCsv('rekap-presensi-murid.csv', [
            'Tanggal', 'Kelas', 'NIS', 'Nama Murid', 'Status', 'Catatan',
        ], $rows->map(fn ($r) => [
            $r->attendance_date,
            $r->schoolClass?->name ?? '',
            $r->student?->nis ?? '',
            $r->student?->name ?? '',
            $r->status,
            $r->note ?? '',
        ])->all());
    }

    public function exportFinance(SchoolContext $schoolContext): StreamedResponse
    {
        $schoolId = $schoolContext->activeSchoolIdFor();
        $rows = Transaction::with(['invoice.student:id,nis,name'])
            ->whereHas('invoice', fn ($q) => $q->ownedBySchool($schoolId))
            ->orderByDesc('payment_date')
            ->get();

        return $this->streamCsv('transaksi-keuangan-spp.csv', [
            'No Kuitansi', 'No Invoice', 'NIS', 'Nama Murid', 'Tanggal Bayar', 'Nominal', 'Metode', 'Status', 'Penerima',
        ], $rows->map(fn (Transaction $t) => [
            $t->receipt_number,
            $t->invoice?->invoice_number ?? '',
            $t->invoice?->student?->nis ?? '',
            $t->invoice?->student?->name ?? '',
            $t->payment_date,
            $t->amount_paid,
            $t->payment_method,
            $t->status,
            $t->recipient_name,
        ])->all());
    }

    private function streamCsv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel reads Indonesian characters cleanly
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function readCsvRows(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            return [];
        }

        $normalizedHeader = array_map(function ($col) {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col);
            return strtolower(trim($clean));
        }, $header);

        $rows = [];
        while (($data = fgetcsv($handle)) !== false) {
            if (count($data) === 1 && trim((string) $data[0]) === '') {
                continue;
            }
            $row = [];
            foreach ($normalizedHeader as $index => $key) {
                $row[$key] = $data[$index] ?? null;
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }
}
