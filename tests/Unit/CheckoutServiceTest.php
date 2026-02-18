<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Ecommerce\Services\CartService;
use App\Application\Ecommerce\Services\CheckoutService;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_an_order_and_clears_cart(): void
    {
        $user = User::factory()->create();

        $p1 = Product::query()->create([
            'name' => 'T-Shirt',
            'price_cents' => 2000,
        ]);

        $p2 = Product::query()->create([
            'name' => 'Cap',
            'price_cents' => 500,
        ]);

        $cartService = $this->app->make(CartService::class);
        $cartService->addItem($user, $p1->id, 2);
        $cartService->addItem($user, $p2->id, 1);

        $checkout = $this->app->make(CheckoutService::class);
        $order = $checkout->checkout($user);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertSame(4500, (int) $order->total_cents);
        $this->assertCount(2, $order->items);

        $cart = $cartService->getOrCreateCartForUser($user);
        $this->assertSame(0, $cart->items()->count());
    }
}
