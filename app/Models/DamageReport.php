<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DamageReport extends Model
{
    protected $fillable = [
        'user_id',
        'road_segment_id',
        'damage_type',
        'severity',
        'description',
        'latitude',
        'longitude',
        'image_path',
        'status',
        'verification_status',
        'verified_by',
        'verified_at',
        'verification_note',
        'road_match_distance_m',
        'road_match_confirmed_by',
        'road_match_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'verified_at' => 'datetime',
            'road_match_distance_m' => 'decimal:2',
            'road_match_confirmed_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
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

    public function surveys(): HasMany
    {
        return $this->hasMany(FieldSurvey::class);
    }
}
