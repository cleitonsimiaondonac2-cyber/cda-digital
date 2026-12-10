<?php
namespace App\Filament\Resources;
use Filament\Resources\Resource;
class DocumentFileResource extends Resource {
    protected static ?string $model = \App\Models\DocumentFile::class;
    public static function getPages(): array { return []; }
}
