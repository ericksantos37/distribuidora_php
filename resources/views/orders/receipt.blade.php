@php
    $money = fn ($value) => 'R$ '.number_format((float) $value, 2, ',', '.');
    $phone = preg_replace('/^(\d{2})(\d{4,5})(\d{4})$/', '($1) $2-$3', $order->phone);
    $zipCode = preg_replace('/^(\d{5})(\d{3})$/', '$1-$2', $order->zip_code);
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>Comprovante do pedido {{ $order->displayNumber() }}</title>
    <style>
        @page { margin: 16mm; }
        body { margin: 0; color: #1f2933; font: 14px/1.5 "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        h1 { margin: 0; font-size: 22px; }
        h2 { margin: 28px 0 6px; font-size: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 0 8px 12px; border-bottom: 1px solid #d5dade; text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        th:first-child, td:first-child { padding-left: 0; text-align: left; white-space: normal; }
        thead th { border-bottom-color: #1f2933; }
        tfoot td { border-bottom: 0; font-size: 18px; font-weight: 700; }
        tr { break-inside: avoid; }
        .muted { color: #5f6b76; }
        .header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; padding-bottom: 14px; border-bottom: 2px solid #1f2933; }
        .footer { margin: 36px 0 0; font-size: 12px; }
        @media screen {
            body { background: #e9ecef; }
            .page, .actions { box-sizing: border-box; max-width: 760px; margin: 0 auto; }
            .page { margin-bottom: 32px; padding: 40px; background: #fff; }
            .actions { padding: 20px 0; text-align: right; }
            .actions button { padding: 10px 20px; border: 0; border-radius: 6px; background: #1f2933; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        }
        @media screen and (max-width: 760px) { .page { padding: 20px 16px; } .actions { padding: 16px; } }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Imprimir</button>
    </div>
    <main class="page">
        <div class="header">
            <div>
                <h1>{{ config('app.name') }}</h1>
                <span class="muted">Comprovante de pedido</span>
            </div>
            <div>
                <strong>Pedido nº {{ $order->displayNumber() }}</strong><br>
                {{ $order->created_at->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}<br>
                Status: {{ $order->status->label() }}
            </div>
        </div>

        <h2>Entrega</h2>
        {{ $order->customer_name }}<br>
        {{ $phone }}<br>
        {{ $order->street }}, {{ $order->number }}{{ $order->complement ? ', '.$order->complement : '' }}<br>
        {{ $order->neighborhood }}, {{ $order->city }}/{{ $order->state }}<br>
        CEP {{ $zipCode }}

        <h2>Itens</h2>
        <table>
            <thead>
                <tr><th>Produto</th><th>Qtd.</th><th>Preço</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $money($item->unit_price) }}</td>
                        <td>{{ $money($item->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3">Total</td><td>{{ $money($order->total) }}</td></tr>
            </tfoot>
        </table>

        @if ($order->payment_method)
            <h2>Forma de pagamento</h2>
            {{ $order->payment_method->label() }}
        @endif

        <p class="footer muted">Este comprovante não é documento fiscal e não substitui a nota fiscal.</p>
    </main>
</body>
</html>
