<?php declare(strict_types=1);

namespace App\GraphQL\Mutations;

use App\Application\Ecommerce\Services\CheckoutService;
use Illuminate\Http\Request;

final readonly class Checkout
{
    public function __construct(
        private CheckoutService $checkoutService,
        private Request $request,
    ) {
    }

    /** @param  array{}  $args */
    public function __invoke(null $_, array $args)
    {
        $user = $this->request->user();

        return $this->checkoutService->checkout($user);
    }
}
