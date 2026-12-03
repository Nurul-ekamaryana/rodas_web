<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RoadSegment extends Model
{
    protected $fillable = [
        'road_number',
        'road_name',
        'road_status',
        'length_km',
        'geometry',
    ];

    protected function casts(): array
    {
        return [
            'length_km' => 'decimal:2',
            'geometry' => 'array',
        ];
    }

    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    public function fieldSurveys(): HasMany
    {
        return $this->hasMany(FieldSurvey::class);
    }

    public function latestVerifiedSurvey(): HasOne
    {
        return $this->hasOne(FieldSurvey::class)
            ->where('verification_status', 'verified')
            ->latestOfMany('surveyed_at');
    }

    public function handlings(): HasMany
    {
        return $this->hasMany(RoadHandling::class);
    }
}
