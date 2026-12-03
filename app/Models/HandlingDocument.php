<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HandlingDocument extends Model
{
    protected $fillable = [
        'road_handling_id',
        'uploaded_by',
        'file_path',
        'original_name',
        'mime_type',
        'category',
        'caption',
    ];

    public function handling(): BelongsTo
    {
        return $this->belongsTo(RoadHandling::class, 'road_handling_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
