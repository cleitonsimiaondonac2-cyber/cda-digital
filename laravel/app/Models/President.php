<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class President extends Model
{
    use HasPublicId, SoftDeletes;

    protected $fillable = [
        'member_id',
        'term_start',
        'term_end',
        'position',
    ];

    protected $casts = [
        'term_start' => 'date',
        'term_end' => 'date',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}