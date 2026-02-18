<?php

declare(strict_types=1);

namespace App\Application\Ecommerce\Services;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\DatabaseManager;
use RuntimeException;

final class CheckoutService
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly DatabaseManager $db,
    ) {
    }

    public function checkout(User $user): Order
    {
        return $this->db->connection()->transaction(function () use ($user) {
            $cart = $this->cartService->getOrCreateCartForUser($user);

            /** @var 
                \Illuminate\Database\Eloquent\Collection<int, CartItem> $items
            */
            $items = $cart->items()->get();

            if ($items->isEmpty()) {
                throw new RuntimeException('Cart is empty.');
            }

            $total = 0;
            foreach ($items as $item) {
                $total += ((int) $item->unit_price_cents) * ((int) $item->quantity);
            }

            $order = Order::query()->create([
                'user_id' => $user->id,
                'total_cents' => $total,
            ]);

            foreach ($items as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price_cents' => $item->unit_price_cents,
                    'product_title' => $item->product_title,
                ]);
            }

            $this->cartService->clear($user);

            return $order;
        });
    }
}
