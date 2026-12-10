<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organ extends Model
{
    use HasFactory;
    use HasPublicId;

    protected $fillable = ['public_id', 'name', 'slug', 'type'];

    protected function casts(): array
    {
        return [];
    }

    public function terms(): HasMany
    {
        return $this->hasMany(OrganTerm::class);
    }
}
