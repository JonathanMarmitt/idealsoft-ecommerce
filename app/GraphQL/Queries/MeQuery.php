<?php declare(strict_types=1);

namespace App\GraphQL\Queries;

use Illuminate\Http\Request;

final readonly class MeQuery
{
    public function __construct(
        private Request $request,
    ) {
    }

    /** @param  array{}  $args */
    public function __invoke(null $_, array $args)
    {
        return $this->request->user();
    }
}
