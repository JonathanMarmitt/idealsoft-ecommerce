<?php declare(strict_types=1);

namespace App\GraphQL\Mutations;

use App\Application\Ecommerce\Services\CartService;
use Illuminate\Http\Request;

final readonly class UpdateCartItemQuantity
{
    public function __construct(
        private CartService $cartService,
        private Request $request,
    ) {
    }

    /** @param  array{productId:string,quantity:int}  $args */
    public function __invoke(null $_, array $args)
    {
        $user = $this->request->user();

        return $this->cartService->updateItemQuantity(
            user: $user,
            productId: (int) $args['productId'],
            quantity: (int) $args['quantity'],
        );
    }
}
