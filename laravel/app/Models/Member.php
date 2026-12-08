<?php

namespace App\Models;

use App\Support\HasPublicId;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;
    use HasPublicId;

    protected $fillable = [
        'member_number',
        'license_number',
        'full_name',
        'status',
        'joined_on',
        'data_quality_flag',
        'source_ref',
        'legacy_ref',
    ];

    protected function casts(): array
    {
        return [
            'joined_on' => 'date',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(MemberStatusHistory::class);
    }

    public function delegations(): HasMany
    {
        return $this->hasMany(Delegation::class);
    }

    public function organMemberships(): HasMany
    {
        return $this->hasMany(OrganMembership::class);
    }
}
