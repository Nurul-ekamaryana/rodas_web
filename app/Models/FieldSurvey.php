<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FieldSurvey extends Model
{
    protected $fillable = [
        'assignment_id',
        'user_id',
        'damage_report_id',
        'road_segment_id',
        'condition',
        'damage_type',
        'severity',
        'description',
        'latitude',
        'longitude',
        'image_path',
        'status',
        'verification_status',
        'surveyed_at',
        'verified_by',
        'verified_at',
        'verification_note',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'surveyed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function surveyor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function roadSegment(): BelongsTo
    {
        return $this->belongsTo(RoadSegment::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
