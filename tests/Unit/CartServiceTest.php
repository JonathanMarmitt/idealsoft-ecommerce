<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Ecommerce\Services\CartService;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_adds_and_updates_cart_items(): void
    {
        $user = User::factory()->create();

        $product = Product::query()->create([
            'name' => 'T-Shirt',
            'price_cents' => 1999,
        ]);

        $service = $this->app->make(CartService::class);

        $cart = $service->addItem($user, $product->id, 2);
        $this->assertSame(1, $cart->items()->count());

        $cart = $service->addItem($user, $product->id, 1);
        $item = $cart->items()->first();

        $this->assertNotNull($item);
        $this->assertSame(3, (int) $item->quantity);

        $cart = $service->updateItemQuantity($user, $product->id, 1);
        $item = $cart->items()->first();

        $this->assertNotNull($item);
        $this->assertSame(1, (int) $item->quantity);
    }
}
