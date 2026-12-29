<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Pedido de outra pessoa responde 404, para não revelar que ele existe. */
class OrderPolicy
{
    public function view(User $user, Order $order): Response
    {
        return $order->user_id === $user->id || $user->hasRole(UserRole::Employee, UserRole::Admin)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function cancel(User $user, Order $order): Response
    {
        return $order->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
