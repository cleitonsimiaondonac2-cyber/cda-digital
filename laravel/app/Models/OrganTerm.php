<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganTerm extends Model
{
    use HasFactory;
    use HasPublicId;

    protected $fillable = ['public_id', 'organ_id', 'term_start', 'term_end', 'status'];

    protected function casts(): array
    {
        return [
            'term_start' => 'date',
            'term_end' => 'date',
        ];
    }

    public function organ(): BelongsTo
    {
        return $this->belongsTo(Organ::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(OrganMembership::class);
    }
}
