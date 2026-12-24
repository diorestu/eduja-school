<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGrade extends Model
{
    use HasFactory;

    public const ASSESSMENT_TYPES = ['Tugas', 'UH', 'UTS', 'UAS'];

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'school_class_id',
        'subject_id',
        'student_id',
        'assessment_type',
        'score',
        'notes',
    ];

    protected $casts = ['score' => 'decimal:2'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
