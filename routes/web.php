<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // A documentação só é acessível em ambiente local.
    if (app()->isLocal()) {
        return redirect()->route('scramble.docs.ui');
    }

    return view('welcome');
});

// Comprovante: só abre com o link assinado gerado em GET /api/orders/{order}/receipt
Route::get('/comprovantes/{order}', [ReceiptController::class, 'show'])->middleware('signed')->name('receipts.show');
