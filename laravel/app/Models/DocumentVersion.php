<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentVersion extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentVersionFactory> */
    use HasFactory;
    use HasPublicId;

    protected $fillable = [
        'document_id',
        'version_no',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'version_no' => 'integer',
            'status' => 'string',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(DocumentFile::class);
    }
}