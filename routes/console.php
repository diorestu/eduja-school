<?php

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\SppTariff;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Artisan command to automatically generate monthly SPP invoices.
 * Usage: php artisan spp:generate-billing
 */
Artisan::command('spp:generate-billing', function () {
    $activeYears = AcademicYear::where('is_active', true)->get();
    if ($activeYears->isEmpty()) {
        $this->error('Tidak ada Tahun Akademik yang aktif.');

        return;
    }

    $date = Carbon::now();
    $monthLabel = 'SPP Bulanan - '.$date->translatedFormat('F').' '.$date->year;
    $generated = 0;

    foreach ($activeYears as $activeYear) {
        $schoolId = $activeYear->school_id;
        $classStudents = ClassStudent::whereHas('schoolClass', function ($q) use ($schoolId, $activeYear) {
            $q->where('school_id', $schoolId)
                ->where('academic_year_id', $activeYear->id);
        })->whereHas('student', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId)
                ->where('is_active', true)
                ->where('status', 'active');
        })->with(['student', 'schoolClass'])->get();

        DB::transaction(function () use ($classStudents, $schoolId, $activeYear, $monthLabel, &$generated) {
            foreach ($classStudents as $cs) {
                $student = $cs->student;
                $class = $cs->schoolClass;

                $existing = Invoice::where('school_id', $schoolId)
                    ->where('student_id', $student->id)
                    ->where('academic_year_id', $activeYear->id)
                    ->whereHas('invoiceItems', function ($q) use ($monthLabel) {
                        $q->where('name', $monthLabel);
                    })->exists();

                if ($existing) {
                    continue;
                }

                $tariff = SppTariff::where('school_id', $schoolId)
                    ->where('academic_year_id', $activeYear->id)
                    ->where('type', 'Bulanan')
                    ->where(function ($q) use ($class) {
                        $q->where('school_class_id', $class->id)->orWhereNull('school_class_id');
                    })
                    ->orderBy('school_class_id', 'desc')
                    ->first();

                if (! $tariff) {
                    continue;
                }

                $invoiceNumber = 'INV/'.Carbon::now()->format('Ymd').'/'.$student->id.'/'.rand(100, 999);

                $invoice = Invoice::create([
                    'student_id' => $student->id,
                    'school_id' => $schoolId,
                    'academic_year_id' => $activeYear->id,
                    'invoice_number' => $invoiceNumber,
                    'due_date' => Carbon::now()->endOfMonth()->toDateString(),
                    'total_amount' => $tariff->amount,
                    'status' => 'Belum Lunas',
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'spp_tariff_id' => $tariff->id,
                    'name' => $monthLabel,
                    'amount' => $tariff->amount,
                ]);

                $generated++;
            }
        });
    }

    $this->info("Berhasil membuat {$generated} invoice SPP baru untuk bulan ".$date->translatedFormat('F').' '.$date->year.'.');
})->purpose('Generate monthly SPP billing automatically');

// Schedule monthly SPP billing generation on the 1st of every month at 00:00
Schedule::command('spp:generate-billing')->monthlyOn(1, '00:00');

Artisan::command('komite:process-billing {--prepare-only : Prepare invoices and reminders without external delivery}', function () {
    $date = now();
    $generated = app(\App\Services\BillingService::class)->process($date);
    $reminders = app(\App\Services\BillingReminderService::class);
    $reminders->prepare($date);
    if (! $this->option('prepare-only')) {
        $reminders->deliverPending();
    }
    $this->info("{$generated} invoice komite baru; periode, denda, dan pengingat diperbarui.");
})->purpose('Generate committee billing periods and process parent reminders');

Schedule::command('komite:process-billing')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('komite:process-billing --prepare-only')->dailyAt('00:00')->withoutOverlapping();
