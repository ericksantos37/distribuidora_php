<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Response;

/** Comprovante para imprimir, aberto no navegador por um link assinado e temporário. */
class ReceiptController extends Controller
{
    public function show(Order $order): Response
    {
        return response()
            ->view('orders.receipt', ['order' => $order->load('items')])
            ->header('Cache-Control', 'private, no-store');
    }
}
