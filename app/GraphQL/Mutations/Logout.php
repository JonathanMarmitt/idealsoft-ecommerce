<?php declare(strict_types=1);

namespace App\GraphQL\Mutations;

use Illuminate\Http\Request;

final readonly class Logout
{
    public function __construct(
        private Request $request,
    ) {
    }

    /** @param  array{}  $args */
    public function __invoke(null $_, array $args): bool
    {
        $user = $this->request->user();

        $token = $user?->currentAccessToken();
        if ($token !== null) {
            $token->delete();
        }

        return true;
    }
}
