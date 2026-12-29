<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Cria o pedido e baixa o estoque. Se algo falhar, nada é salvo.
     * O preço vem sempre do banco, nunca do cliente.
     *
     * @param  list<array{product_id: int, quantity: int}>  $items
     */
    public static function place(User $user, array $items, PaymentMethod $paymentMethod): self
    {
        self::ensureDeliveryInfo($user);

        return DB::transaction(function () use ($user, $items, $paymentMethod) {
            $products = Product::active()
                ->whereKey(array_column($items, 'product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $errors = [];
            $totalInCents = 0;

            foreach (array_values($items) as $index => $item) {
                $product = $products->get($item['product_id']);
                $quantity = (int) $item['quantity'];

                if (! $product) {
                    $errors["items.{$index}.product_id"] = 'Produto indisponível.';

                    continue;
                }

                // A condição de estoque no próprio UPDATE impede vender a mesma unidade duas vezes.
                $reserved = Product::whereKey($product->id)
                    ->where('stock', '>=', $quantity)
                    ->decrement('stock', $quantity);

                if (! $reserved) {
                    $errors["items.{$index}.quantity"] = "Estoque insuficiente para {$product->name}. Disponível: {$product->stock}.";

                    continue;
                }

                // Conta em centavos para não haver erro de arredondamento.
                $subtotalInCents = (int) round((float) $product->currentPrice() * 100) * $quantity;
                $totalInCents += $subtotalInCents;

                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->currentPrice(),
                    'quantity' => $quantity,
                    'subtotal' => self::centsToDecimal($subtotalInCents),
                ];
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $order = new self;
            $order->forceFill([
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_method' => $paymentMethod,
                'total' => self::centsToDecimal($totalInCents),
                'customer_name' => $user->name,
                ...$user->only([
                    'phone', 'zip_code', 'street', 'number', 'complement', 'neighborhood', 'city', 'state',
                ]),
            ])->save();
            $order->items()->createMany($lines);

            return $order;
        });
    }

    /** Muda o status e, se for cancelamento, devolve os itens ao estoque. */
    public function changeStatus(OrderStatus $next): void
    {
        DB::transaction(function () use ($next) {
            $current = self::whereKey($this->id)->lockForUpdate()->firstOrFail()->status;

            abort_unless(
                $current->canChangeTo($next),
                409,
                "Um pedido com status \"{$current->label()}\" não pode mudar para \"{$next->label()}\"."
            );

            // Só muda se ninguém mudou antes; evita devolver o estoque duas vezes.
            $changed = self::whereKey($this->id)->where('status', $current)->update(['status' => $next]);
            abort_unless($changed === 1, 409, 'O pedido acabou de ser alterado. Tente novamente.');

            if ($next === OrderStatus::Cancelled) {
                foreach ($this->items()->whereNotNull('product_id')->orderBy('product_id')->get() as $item) {
                    Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }
        });

        $this->refresh();
    }

    /** Número mostrado ao cliente, por exemplo: 000042. */
    public function displayNumber(): string
    {
        return str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    private static function ensureDeliveryInfo(User $user): void
    {
        $missing = $user->missingDeliveryFields();

        if ($missing) {
            throw ValidationException::withMessages(
                array_fill_keys($missing, 'Complete seu telefone e endereço antes de fazer o pedido.')
            );
        }
    }

    private static function centsToDecimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
