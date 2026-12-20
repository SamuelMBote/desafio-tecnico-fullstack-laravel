<?php

use App\Http\Controllers\SolicitacaoReembolsoController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [SolicitacaoReembolsoController::class, 'listar'])->name('dashboard');
    Route::get('solicitacoes/nova', [SolicitacaoReembolsoController::class, 'nova'])->name('solicitacoes.nova');
    Route::post('solicitacoes/{protocolo}/identificacao', [SolicitacaoReembolsoController::class, 'salvarIdentificacao'])
        ->whereUlid('protocolo')->name('solicitacoes.salvar-identificacao');
    Route::get('solicitacoes/{solicitacao:protocolo}/identificacao', [SolicitacaoReembolsoController::class, 'identificacao'])->name('solicitacoes.identificacao');
    Route::get('solicitacoes/{solicitacao:protocolo}/continuar', [SolicitacaoReembolsoController::class, 'continuar'])->name('solicitacoes.continuar');
    Route::get('solicitacoes/{solicitacao:protocolo}/despesas', [SolicitacaoReembolsoController::class, 'despesas'])->name('solicitacoes.despesas');
});

require __DIR__.'/settings.php';
