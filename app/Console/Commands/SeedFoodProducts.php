<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SeedFoodProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:seed-food-products {count=12}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate random food products for local development';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = (int) $this->argument('count');
        if ($count <= 0) {
            $this->error('Count must be a positive integer.');

            return self::FAILURE;
        }

        $items = $this->foodCatalog();
        $created = 0;

        for ($i = 0; $i < $count; $i++) {
            $seed = $items[array_rand($items)];

            $name = $seed['name'];
            $category = $seed['category'];
            $dietary = $seed['dietary_tags'];
            $allergens = $seed['allergens'];

            $priceCents = random_int(599, 2999);
            $calories = random_int(120, 850);

            $sku = strtoupper(Str::random(10));

            $keywords = implode(',', array_filter([
                $category,
                'food',
                $seed['image_keyword'],
            ]));

            $imageUrl = sprintf('https://picsum.photos/seed/%s/800/600', urlencode($keywords.'-'.random_int(1, 1000000)));

            Product::query()->create([
                'name' => $name,
                'description' => $seed['description'],
                'category' => $category,
                'sku' => $sku,
                'price_cents' => $priceCents,
                'image_url' => $imageUrl,
                'image_alt' => $name,
                'dietary_tags' => $dietary,
                'allergens' => $allergens,
                'calories' => $calories,
                'is_active' => true,
            ]);

            $created++;
        }

        $this->info("Created {$created} products.");

        return self::SUCCESS;
    }

    /** @return array<int, array{name:string,description:string,category:string,image_keyword:string,dietary_tags:array<int,string>,allergens:array<int,string>}> */
    private function foodCatalog(): array
    {
        return [
            [
                'name' => 'Margherita Pizza',
                'description' => 'Classic tomato, mozzarella, and basil on a crispy crust.',
                'category' => 'Pizza',
                'image_keyword' => 'pizza',
                'dietary_tags' => ['vegetarian'],
                'allergens' => ['gluten', 'dairy'],
            ],
            [
                'name' => 'Chicken Teriyaki Bowl',
                'description' => 'Grilled chicken with teriyaki glaze, rice, and vegetables.',
                'category' => 'Bowls',
                'image_keyword' => 'teriyaki',
                'dietary_tags' => [],
                'allergens' => ['soy'],
            ],
            [
                'name' => 'Avocado Toast',
                'description' => 'Sourdough topped with smashed avocado, lemon, and chili flakes.',
                'category' => 'Breakfast',
                'image_keyword' => 'avocado',
                'dietary_tags' => ['vegetarian'],
                'allergens' => ['gluten'],
            ],
            [
                'name' => 'Caesar Salad',
                'description' => 'Romaine, parmesan, croutons, and creamy caesar dressing.',
                'category' => 'Salads',
                'image_keyword' => 'salad',
                'dietary_tags' => [],
                'allergens' => ['dairy', 'egg', 'gluten'],
            ],
            [
                'name' => 'Vegan Buddha Bowl',
                'description' => 'Roasted veggies, quinoa, chickpeas, and tahini dressing.',
                'category' => 'Bowls',
                'image_keyword' => 'buddha bowl',
                'dietary_tags' => ['vegan', 'gluten-free'],
                'allergens' => ['sesame'],
            ],
            [
                'name' => 'Chocolate Brownie',
                'description' => 'Fudgy chocolate brownie with a crisp top.',
                'category' => 'Dessert',
                'image_keyword' => 'brownie',
                'dietary_tags' => ['vegetarian'],
                'allergens' => ['gluten', 'egg', 'dairy'],
            ],
            [
                'name' => 'Spicy Tuna Roll',
                'description' => 'Sushi roll with spicy tuna and cucumber.',
                'category' => 'Sushi',
                'image_keyword' => 'sushi',
                'dietary_tags' => [],
                'allergens' => ['fish'],
            ],
            [
                'name' => 'Cheeseburger',
                'description' => 'Juicy beef patty, cheddar, lettuce, tomato, and pickles.',
                'category' => 'Burgers',
                'image_keyword' => 'burger',
                'dietary_tags' => [],
                'allergens' => ['gluten', 'dairy'],
            ],
        ];
    }
}
