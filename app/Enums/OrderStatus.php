<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Delivering = 'delivering';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Delivering => 'Em entrega',
            self::Delivered => 'Entregue',
            self::Cancelled => 'Cancelado',
        };
    }

    /** Entregue e cancelado são finais. */
    public function canChangeTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Delivering, self::Cancelled], true),
            self::Delivering => in_array($next, [self::Delivered, self::Cancelled], true),
            self::Delivered, self::Cancelled => false,
        };
    }
}
