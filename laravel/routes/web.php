<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Website\HomeController;
use App\Http\Controllers\Website\PaginaController;
use App\Http\Controllers\Website\NoticiaController;
use App\Http\Controllers\Website\ActividadeController;
use App\Http\Controllers\Website\EventoController;
use App\Http\Controllers\Website\DocumentoController;
use App\Http\Controllers\Website\RevistaController;
use App\Http\Controllers\Website\ParceiroController;
use App\Http\Controllers\Website\MembroPublicoController;
use App\Http\Controllers\Website\ContactoController;
use App\Http\Controllers\Website\NewsletterController;
use App\Http\Controllers\Website\VerificarController;
use App\Http\Controllers\Website\AssistenteController;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/pagina/{slug}', [PaginaController::class, 'show'])->name('pagina.show');

Route::get('/noticias', [NoticiaController::class, 'index'])->name('noticias.index');
Route::get('/noticias/{slug}', [NoticiaController::class, 'show'])->name('noticias.show');

Route::get('/atividades', [ActividadeController::class, 'index'])->name('atividades.index');
Route::get('/atividades/{slug}', [ActividadeController::class, 'show'])->name('atividades.show');

Route::get('/eventos', [EventoController::class, 'index'])->name('eventos.index');
Route::get('/eventos/{slug}', [EventoController::class, 'show'])->name('eventos.show');

Route::get('/documentos', [DocumentoController::class, 'index'])->name('documentos.index');
Route::get('/documentos/{slug}', [DocumentoController::class, 'show'])->name('documentos.show');
Route::get('/documentos/{slug}/download', [DocumentoController::class, 'download'])->name('documentos.download');

Route::get('/revistas', [RevistaController::class, 'index'])->name('revistas.index');
Route::get('/revistas/{slug}', [RevistaController::class, 'show'])->name('revistas.show');
Route::get('/revistas/{slug}/download', [RevistaController::class, 'download'])->name('revistas.download');

Route::get('/parceiros', [ParceiroController::class, 'index'])->name('parceiros.index');

Route::get('/membros', [MembroPublicoController::class, 'index'])->name('membros.index');

Route::get('/contacto', [ContactoController::class, 'index'])->name('contacto.index');
Route::post('/contacto', [ContactoController::class, 'store'])->name('contacto.store')->middleware('throttle:5,10');

Route::post('/newsletter', [NewsletterController::class, 'store'])->name('newsletter.store')->middleware('throttle:5,10');

Route::get('/verificar', [VerificarController::class, 'index'])->name('verificar.index');
Route::get('/verificar/assinado/{user}', [VerificarController::class, 'assinado'])->name('verificar.assinado');

Route::get('/assistente', [AssistenteController::class, 'index'])->name('assistente.index');