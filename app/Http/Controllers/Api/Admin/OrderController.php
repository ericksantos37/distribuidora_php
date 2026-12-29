<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListOrdersRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Admin - Pedidos')]
class OrderController extends Controller
{
    /** Listar todos os pedidos */
    public function index(ListOrdersRequest $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            Order::with('items')
                ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
        );
    }

    /** Mudar o status do pedido (cancelar devolve o estoque) */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): OrderResource
    {
        $order->changeStatus($request->enum('status', OrderStatus::class));

        return new OrderResource($order->load('items'));
    }
}
