<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

// Comprovante: só abre com o link assinado gerado em GET /api/orders/{order}/receipt
Route::get('/comprovantes/{order}', [ReceiptController::class, 'show'])->middleware('signed')->name('receipts.show');

// Todas as telas do site são do Vue (resources/js). Estes prefixos ficam com o backend.
Route::view('/{path?}', 'app')
    ->where('path', '(?!(?:api|docs|storage|build|images|comprovantes|up|_scramble)(?:/|$)).*')
    ->name('site');
