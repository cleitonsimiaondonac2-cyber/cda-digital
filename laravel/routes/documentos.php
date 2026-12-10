<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Documents\UploadController;
use App\Http\Controllers\Documents\VersionController;
use App\Http\Controllers\Documents\PublicationController;

Route::post('/documentos/upload', [UploadController::class,'store']);
Route::post('/documentos/{document}/versoes', [VersionController::class,'store']);
Route::post('/documentos/{document}/publicar', [PublicationController::class,'store']);
Route::post('/documentos/{document}/grants', [PublicationController::class,'grants']);
Route::get('/documentos/{document}/stream', [PublicationController::class,'stream'])->name('documentos.stream');
