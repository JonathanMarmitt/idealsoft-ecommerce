<?php

declare(strict_types=1);

namespace App\Application\Ecommerce\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\DatabaseManager;

final class CartService
{
    public function __construct(
        private readonly DatabaseManager $db,
    ) {
    }

    public function getOrCreateCartForUser(User $user): Cart
    {
        return Cart::query()->firstOrCreate([
            'user_id' => $user->id,
        ]);
    }

    public function addItem(User $user, int $productId, int $quantity): Cart
    {
        return $this->db->connection()->transaction(function () use ($user, $productId, $quantity) {
            $cart = $this->getOrCreateCartForUser($user);

            $product = Product::query()->findOrFail($productId);

            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->first();

            if ($item === null) {
                CartItem::query()->create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price_cents' => (int) $product->price_cents,
                    'product_title' => $product->name,
                ]);

                return $cart;
            }

            $item->quantity = $item->quantity + $quantity;
            $item->unit_price_cents = (int) $product->price_cents;
            $item->product_title = $product->name;
            $item->save();

            return $cart;
        });
    }

    public function updateItemQuantity(User $user, int $productId, int $quantity): Cart
    {
        return $this->db->connection()->transaction(function () use ($user, $productId, $quantity) {
            $cart = $this->getOrCreateCartForUser($user);

            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $productId)
                ->firstOrFail();

            if ($quantity <= 0) {
                $item->delete();

                return $cart;
            }

            $item->quantity = $quantity;
            $item->save();

            return $cart;
        });
    }

    public function clear(User $user): void
    {
        $cart = $this->getOrCreateCartForUser($user);

        CartItem::query()->where('cart_id', $cart->id)->delete();
    }
}
