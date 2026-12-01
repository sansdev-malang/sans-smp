<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParentAnnouncement extends Model
{
    protected $fillable = [
        'title',
        'content',
        'category',
        'target_type',
        'target_classroom_ids',
        'attachment',
        'is_active',
        'is_pinned',
        'publish_date',
        'expiry_date',
        'created_by',
    ];

    protected $casts = [
        'target_classroom_ids' => 'array',
        'is_active' => 'boolean',
        'is_pinned' => 'boolean',
        'publish_date' => 'datetime',
        'expiry_date' => 'date',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
