<?php
namespace App\Filament\Resources;
use Filament\Resources\Resource;
class OcrJobResource extends Resource {
    protected static ?string $model = \App\Models\OcrJob::class;
    public static function getPages(): array { return []; }
}
