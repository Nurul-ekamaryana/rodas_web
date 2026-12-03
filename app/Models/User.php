<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'email',
        'google_id',
        'avatar',
        'username',
        'password',
        'notlp',
        'alamat',
        'id_jabatan',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function role()
    {
        return $this->belongsTo('App\\Models\\Role', 'id_jabatan');
    }

    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Assignment::class, 'petugas_id');
    }

    public function fieldSurveys(): HasMany
    {
        return $this->hasMany(FieldSurvey::class);
    }

    public function roadHandlings(): HasMany
    {
        return $this->hasMany(RoadHandling::class, 'assigned_to');
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(HandlingDocument::class, 'uploaded_by');
    }
}