<?php declare(strict_types=1);

namespace App\GraphQL\Queries;

use App\Application\Ecommerce\Services\CartService;
use Illuminate\Http\Request;

final readonly class CartQuery
{
    public function __construct(
        private CartService $cartService,
        private Request $request,
    ) {
    }

    /** @param  array{}  $args */
    public function __invoke(null $_, array $args)
    {
        $user = $this->request->user();

        return $this->cartService->getOrCreateCartForUser($user);
    }
}
