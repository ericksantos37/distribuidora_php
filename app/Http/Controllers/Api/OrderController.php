<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

#[Group('Pedidos')]
class OrderController extends Controller
{
    /** Listar meus pedidos */
    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            Order::with('items')->whereBelongsTo($request->user())->latest('id')->paginate(10)
        );
    }

    /** Fazer um pedido (exige telefone e endereço na conta) */
    public function store(StoreOrderRequest $request): OrderResource
    {
        $order = Order::place(
            $request->user(),
            $request->validated('items'),
            $request->enum('payment_method', PaymentMethod::class),
        );

        return new OrderResource($order->load('items'));
    }

    /** Ver pedido */
    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load('items'));
    }

    /** Cancelar meu pedido (só enquanto estiver pendente) */
    public function cancel(Order $order): OrderResource
    {
        Gate::authorize('cancel', $order);
        abort_unless($order->status === OrderStatus::Pending, 409, 'Só é possível cancelar pedidos pendentes.');

        $order->changeStatus(OrderStatus::Cancelled);

        return new OrderResource($order->load('items'));
    }

    /**
     * Gerar link do comprovante para imprimir
     *
     * O link abre direto no navegador, sem token, e vale por 30 minutos.
     */
    public function receipt(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        $expiresAt = now()->addMinutes(30);

        return response()->json([
            'print_url' => URL::temporarySignedRoute('receipts.show', $expiresAt, $order),
            'expires_at' => $expiresAt,
        ]);
    }
}
