<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCard extends Model
{
    use HasFactory;

    protected $table = 'report_cards';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'classroom_id',
        'semester',
        'report_type',
        'report_date',
        'homeroom_teacher_name',
        'principal_name',
        'grades_summary',
        'attendance_summary',
        'extracurriculars',
        'homeroom_notes',
        'pdf_file',
        'status',
        'published_at',
    ];

    protected $casts = [
        'report_date' => 'date',
        'published_at' => 'datetime',
        'grades_summary' => 'array',
        'attendance_summary' => 'array',
        'extracurriculars' => 'array',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }
}
