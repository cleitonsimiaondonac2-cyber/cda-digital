<?php
namespace App\Filament\Resources;
use Filament\Resources\Resource;
class DocumentResource extends Resource {
    protected static ?string $model = \App\Models\Document::class;
    public static function getPages(): array { return []; }
}
