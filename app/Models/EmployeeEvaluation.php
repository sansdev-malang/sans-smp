<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeEvaluation extends Model
{
    use HasFactory;

    public const STATUS_MONITORING = 'monitoring';
    public const STATUS_RESOLVED = 'resolved';

    public const STATUSES = [
        self::STATUS_MONITORING => 'Dalam Pemantauan',
        self::STATUS_RESOLVED => 'Selesai',
    ];

    protected $fillable = [
        'hrd_evaluation_id',
        'employee_id',
        'employee_email',
        'evaluation_date',
        'case_title',
        'evaluation_result',
        'follow_up',
        'status',
        'creator_name',
        'acknowledged_at',
        'acknowledged_by_user_id',
        'acknowledged_by_name',
        'synced_back_at',
    ];

    protected function casts(): array
    {
        return [
            'evaluation_date' => 'date',
            'acknowledged_at' => 'datetime',
            'synced_back_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function scopePendingForEmployee($query, int $employeeId)
    {
        return $query->where('employee_id', $employeeId)
            ->whereNull('acknowledged_at')
            ->orderBy('evaluation_date')
            ->orderBy('id');
    }
}
