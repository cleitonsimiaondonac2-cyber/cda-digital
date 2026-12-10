<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use HasPublicId, SoftDeletes;

    protected $fillable = [
        'slug',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'location',
        'image',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function images()
    {
        return $this->hasMany(ActivityImage::class);
    }
}