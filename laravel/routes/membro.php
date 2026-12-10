<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Membro\HomeController;
use App\Http\Controllers\Membro\QuotaController;
use App\Http\Controllers\Membro\RequerimentoController;
use App\Http\Controllers\Membro\DocumentoController;
use App\Http\Controllers\Membro\PerfilController;
use App\Http\Controllers\Membro\SegurancaController;

Route::prefix('membro')->middleware('auth')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('membro.home');
    Route::get('/quotas', [QuotaController::class, 'index'])->name('membro.quotas.index');
    Route::get('/quotas/{quota}', [QuotaController::class, 'show'])->name('membro.quotas.show');
    Route::get('/quotas/{quota}/talao', [QuotaController::class, 'talao'])->name('membro.quotas.talao');
    Route::get('/quotas/{quota}/comprovativo', [QuotaController::class, 'comprovativo'])->name('membro.quotas.comprovativo');
    Route::get('/requerimentos', [RequerimentoController::class, 'index'])->name('membro.requerimentos.index');
    Route::get('/requerimentos/create', [RequerimentoController::class, 'create'])->name('membro.requerimentos.create');
    Route::post('/requerimentos', [RequerimentoController::class, 'store'])->name('membro.requerimentos.store');
    Route::get('/requerimentos/{request}', [RequerimentoController::class, 'show'])->name('membro.requerimentos.show');
    Route::post('/requerimentos/{request}/anexos', [RequerimentoController::class, 'anexos'])->name('membro.requerimentos.anexos');
    Route::get('/documentos', [DocumentoController::class, 'index'])->name('membro.documentos.index');
    Route::get('/documentos/{document}', [DocumentoController::class, 'show'])->name('membro.documentos.show');
    Route::get('/perfil', [PerfilController::class, 'show'])->name('membro.perfil.show');
    Route::put('/perfil', [PerfilController::class, 'update'])->name('membro.perfil.update');
    Route::get('/seguranca', [SegurancaController::class, 'index'])->name('membro.seguranca.index');
    Route::put('/seguranca/senha', [SegurancaController::class, 'senha'])->name('membro.seguranca.senha');
    Route::post('/seguranca/2fa', [SegurancaController::class, 'twoFactor'])->name('membro.seguranca.2fa');
    Route::get('/declaracao-quitacao', [QuotaController::class, 'declaracaoQuitacao'])->name('membro.declaracao-quitacao');
});
