<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbtExamResult extends Model
{
    use HasFactory;

    protected $table = 'cbt_exam_results';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'classroom_id',
        'subject_id',
        'subject_name',
        'assessment_type',
        'exam_title',
        'exam_date',
        'score',
        'max_score',
        'class_average',
        'status',
        'note',
        'cbt_exam_id',
    ];

    protected $casts = [
        'exam_date' => 'date',
        'score' => 'float',
        'max_score' => 'float',
        'class_average' => 'float',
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

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
