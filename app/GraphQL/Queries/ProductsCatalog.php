<?php declare(strict_types=1);

namespace App\GraphQL\Queries;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

final readonly class ProductsCatalog
{
    /** @param  array{first:int,after?:string}  $args */
    public function __invoke(null $_, array $args)
    {
        $first = $args['first'];
        $after = $args['after'] ?? null;

        $query = Product::query()
            ->where('is_active', true)
            ->orderByDesc('id');

        if ($after) {
            $query->where('id', '<', base64_decode(str_replace('ProductCursor:', '', $after)));
        }

        $items = $query->take($first + 1)->get();

        $hasNextPage = $items->count() > $first;
        $edges = $items->take($first)->map(fn ($item) => [
            'node' => $item,
            'cursor' => 'ProductCursor:' . base64_encode((string) $item->id),
        ])->values();

        $endCursor = $edges->isNotEmpty() ? $edges->last()['cursor'] : null;

        return [
            'edges' => $edges,
            'pageInfo' => [
                'hasNextPage' => $hasNextPage,
                'endCursor' => $endCursor,
            ],
        ];
    }
}
