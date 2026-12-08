<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentFactory> */
    use HasFactory;
    use HasPublicId;

    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'type',
        'reference',
        'year',
        'issuer',
        'summary',
        'status',
        'featured',
        'curated_at',
        'curated_by',
        'source_ref',
        'legacy_ref',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'featured' => 'boolean',
            'curated_at' => 'datetime',
            'status' => 'string',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DocumentCategory::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(DocumentPublication::class);
    }

    public function accessGrants(): HasMany
    {
        return $this->hasMany(DocumentAccessGrant::class);
    }

    public function curatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curated_by');
    }
}