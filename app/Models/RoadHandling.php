<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoadHandling extends Model
{
    protected $fillable = [
        'road_segment_id',
        'damage_report_id',
        'assigned_to',
        'created_by',
        'handling_type',
        'description',
        'status',
        'progress_percent',
        'started_on',
        'target_completion_on',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'progress_percent' => 'integer',
            'started_on' => 'date',
            'target_completion_on' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function roadSegment(): BelongsTo
    {
        return $this->belongsTo(RoadSegment::class);
    }

    public function damageReport(): BelongsTo
    {
        return $this->belongsTo(DamageReport::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(HandlingDocument::class);
    }
}
