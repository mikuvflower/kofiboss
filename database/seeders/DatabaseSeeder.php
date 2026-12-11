<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\AddonIngredient;
use App\Models\Category;
use App\Models\CupSize;
use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::updateOrCreate(['email' => 'owner@kofiboss.local'], [
            'name' => 'Shop Owner',
            'password' => Hash::make('password'),
            'role' => 'owner',
            'is_active' => true,
        ]);
        User::updateOrCreate(['email' => 'staff@kofiboss.local'], [
            'name' => 'POS Staff',
            'password' => Hash::make('password'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        Category::whereIn('name', ['Milk Tea', 'Coffee', 'Fruit Tea', 'Frappe', 'Refreshers'])
            ->update(['is_active' => false]);
        Product::whereIn('sku', ['BSMT', 'CMT', 'AMER', 'FRUIT'])
            ->update(['is_active' => false, 'is_available' => false]);

        $categoryNames = [
            'Pure Delights',
            'Ice Cream Delights',
            'Frost & Soda - Pure',
            'Frost & Soda - Creamy',
            'BIG',
            'Add On',
        ];
        $categories = collect($categoryNames)->mapWithKeys(function (string $name) {
            return [$name => Category::updateOrCreate(['name' => $name], ['is_active' => true])];
        });

        $cups = [
            12 => CupSize::firstOrCreate(['name' => '12 oz'], ['capacity' => 12, 'price_adjustment' => 0, 'is_active' => true]),
            16 => CupSize::firstOrCreate(['name' => '16 oz'], ['capacity' => 16, 'price_adjustment' => 15, 'is_active' => true]),
            22 => CupSize::firstOrCreate(['name' => '22 oz'], ['capacity' => 22, 'price_adjustment' => 30, 'is_active' => true]),
        ];
        $addonCup = CupSize::firstOrCreate(
            ['name' => 'Add-on portion'],
            ['capacity' => 0, 'price_adjustment' => 0, 'is_active' => true],
        );

        $ingredients = [];
        $ingredientRows = [
            ['Milk', 'MILK', 'Dairy', 'ml', 3000, 0.12],
            ['Brown Sugar Syrup', 'BSS', 'Syrups', 'ml', 1000, 0.08],
            ['Tapioca Pearls', 'PEARL', 'Toppings', 'g', 5000, 0.05],
            ['Tea Powder', 'TEA', 'Powder', 'g', 1000, 0.15],
            ['Coffee Powder', 'COFFEE', 'Powder', 'g', 1000, 0.18],
            ['Cream Cheese', 'CREAM', 'Dairy', 'g', 1000, 0.20],
            ['Chocolate Powder', 'CHOCO', 'Powder', 'g', 1000, 0.20],
            ['Matcha Powder', 'MATCHA', 'Powder', 'g', 1000, 0.25],
            ['Strawberry Syrup', 'STRAW', 'Syrups', 'ml', 1000, 0.10],
            ['Caramel Syrup', 'CARAMEL', 'Syrups', 'ml', 1000, 0.10],
            ['Soda Syrup', 'SODA', 'Syrups', 'ml', 1000, 0.08],
            ['Ube Powder', 'UBE', 'Powder', 'g', 1000, 0.20],
            ['Cookies and Cream Crumbs', 'COOKIES', 'Toppings', 'g', 1000, 0.15],
            ['Whipped Cream', 'WHIP', 'Dairy', 'g', 1000, 0.10],
            ['Coffee Jelly', 'JELLY', 'Toppings', 'g', 1000, 0.08],
            ['Nata de Coco', 'NATA', 'Toppings', 'g', 1000, 0.08],
            ['Pudding', 'PUDDING', 'Toppings', 'g', 1000, 0.10],
            ['12 oz Cup', 'CUP12', 'Packaging', 'pcs', 100, 3],
            ['16 oz Cup', 'CUP16', 'Packaging', 'pcs', 100, 4],
            ['22 oz Cup', 'CUP22', 'Packaging', 'pcs', 100, 5],
        ];

        foreach ($ingredientRows as [$name, $sku, $category, $unit, $minimum, $cost]) {
            $ingredient = Ingredient::updateOrCreate(['sku' => $sku], [
                'name' => $name,
                'category' => $category,
                'unit' => $unit,
                'minimum_stock' => $minimum,
                'cost_per_unit' => $cost,
                'is_active' => true,
            ]);
            Inventory::firstOrCreate(
                ['ingredient_id' => $ingredient->id],
                ['quantity' => $unit === 'pcs' ? 200 : 10000, 'last_movement_at' => now()],
            );
            $ingredients[$sku] = $ingredient;
        }

        $baseDrinks = [
            ['Chocolate', 49],
            ['Matcha', 49],
            ['Strawberry Pink Boss', 59],
            ['Caramel Macchiato', 39],
            ['Spanish Latte', 49],
            ['Strawberry Matcha', 59],
            ['Choco Matcha', 59],
            ['Black Pink Boss', 59],
            ['Dirty Matcha', 59],
            ['Mocha', 49],
            ['Choco Strawberry', 59],
            ['Cafe Americano', 39],
            ['Cafe Latte', 49],
            ["Cookies N' Cream", 59],
            ['Ube Taro Boss', 59],
        ];

        $catalog = [];
        foreach ([
            ['Pure Delights', 'PURE', 'Pure', 0],
            ['Ice Cream Delights', 'ICE', 'Ice Cream', 10],
            ['Frost & Soda - Pure', 'FROST', 'Frost', 10],
            ['Frost & Soda - Creamy', 'CREAMY', 'Creamy Frost', 20],
        ] as [$categoryName, $prefix, $style, $priceAdjustment]) {
            foreach ($baseDrinks as [$drinkName, $basePrice]) {
                $catalog[] = [
                    $categoryName,
                    $prefix,
                    "{$drinkName} ({$style})",
                    $basePrice + $priceAdjustment,
                    false,
                ];
            }

            if (str_starts_with($categoryName, 'Frost & Soda')) {
                foreach ([
                    ['Soda - Green Apple', 49],
                    ['Soda - Blueberry', 49],
                    ['Soda - Mango', 49],
                    ['Soda - Passion Fruit', 49],
                    ['Soda - Strawberry', 49],
                ] as [$drinkName, $basePrice]) {
                    $catalog[] = [$categoryName, $prefix, $drinkName, $basePrice + $priceAdjustment, false];
                }
            }
        }

        $catalog[] = ['BIG', 'BIG', 'Big Boss (22 oz)', 100, true];
        foreach ([
            ['Tapioca Pearls', 15],
            ['Cream Cheese', 20],
            ['Coffee Jelly', 15],
            ['Nata de Coco', 15],
            ['Pudding', 20],
            ['Extra Milk', 10],
            ['Extra Syrup', 10],
        ] as [$addonName, $price]) {
            $catalog[] = ['Add On', 'ADDON', $addonName, $price, true];
        }

        foreach ($catalog as [$categoryName, $prefix, $name, $price, $singleSize]) {
            $skuSlug = strtoupper(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
            $sku = substr("{$prefix}-{$skuSlug}", 0, 50);
            $product = Product::updateOrCreate(['sku' => $sku], [
                'category_id' => $categories[$categoryName]->id,
                'name' => $name,
                'base_price' => $price,
                'is_active' => true,
                'is_available' => true,
            ]);

            $productCups = $categoryName === 'Add On'
                ? [$addonCup]
                : ($singleSize ? [$cups[22]] : array_values($cups));
            $product->cupSizes()->sync(collect($productCups)->pluck('id')->all());

            foreach ($productCups as $cup) {
                $recipe = Recipe::firstOrCreate(
                    ['product_id' => $product->id, 'cup_size_id' => $cup->id, 'version' => 1],
                    ['is_active' => true],
                );

                foreach ($this->recipeFor($name, $categoryName, (int) $cup->capacity, $ingredients) as [$ingredientSku, $quantity, $unit]) {
                    RecipeIngredient::firstOrCreate(
                        ['recipe_id' => $recipe->id, 'ingredient_id' => $ingredients[$ingredientSku]->id],
                        ['quantity' => $quantity, 'unit' => $unit],
                    );
                }
            }
        }

        $addonDefinitions = [
            ['Extra Tapioca Pearls', 15, 'PEARL', 20, 'g'],
            ['Cream Cheese', 20, 'CREAM', 30, 'g'],
            ['Coffee Jelly', 15, 'JELLY', 30, 'g'],
            ['Nata de Coco', 15, 'NATA', 30, 'g'],
            ['Pudding', 20, 'PUDDING', 30, 'g'],
            ['Extra Milk', 10, 'MILK', 50, 'ml'],
            ['Extra Syrup', 10, 'BSS', 20, 'ml'],
        ];
        $addons = [];
        foreach ($addonDefinitions as [$name, $price, $ingredientSku, $quantity, $unit]) {
            $addon = Addon::updateOrCreate(['name' => $name], ['selling_price' => $price, 'is_active' => true]);
            AddonIngredient::updateOrCreate(
                ['addon_id' => $addon->id, 'ingredient_id' => $ingredients[$ingredientSku]->id],
                ['quantity' => $quantity, 'unit' => $unit],
            );
            $addons[] = $addon->id;
        }

        Product::whereIn('category_id', $categories->except('Add On')->pluck('id'))
            ->get()
            ->each(fn (Product $product) => $product->addons()->sync($addons));
    }

    private function recipeFor(string $name, string $categoryName, int $capacity, array $ingredients): array
    {
        if ($categoryName === 'Add On') {
            $ingredientMap = [
                'Tapioca Pearls' => ['PEARL', 20, 'g'],
                'Cream Cheese' => ['CREAM', 30, 'g'],
                'Coffee Jelly' => ['JELLY', 30, 'g'],
                'Nata de Coco' => ['NATA', 30, 'g'],
                'Pudding' => ['PUDDING', 30, 'g'],
                'Extra Milk' => ['MILK', 50, 'ml'],
                'Extra Syrup' => ['BSS', 20, 'ml'],
            ];
            return [$ingredientMap[$name]];
        }

        $size = match ($capacity) {
            12 => ['CUP12', 100],
            16 => ['CUP16', 150],
            default => ['CUP22', 200],
        };
        $requirements = [[$size[0], 1, 'pcs']];

        if (str_starts_with($name, 'Soda -')) {
            $requirements[] = ['SODA', $capacity === 12 ? 40 : ($capacity === 16 ? 50 : 60), 'ml'];
            return $requirements;
        }

        $isAmericano = str_contains($name, 'Cafe Americano');
        if (! $isAmericano) {
            $milk = $capacity === 12 ? 100 : ($capacity === 16 ? 150 : 200);
            $requirements[] = ['MILK', $milk, 'ml'];
        }
        if (str_contains($name, 'Chocolate')) {
            $requirements[] = ['CHOCO', 20, 'g'];
        } elseif (str_contains($name, 'Matcha')) {
            $requirements[] = ['MATCHA', 10, 'g'];
        } elseif (str_contains($name, 'Strawberry')) {
            $requirements[] = ['STRAW', 25, 'ml'];
        } elseif (str_contains($name, 'Ube')) {
            $requirements[] = ['UBE', 20, 'g'];
        } elseif (str_contains($name, 'Cookies')) {
            $requirements[] = ['COOKIES', 20, 'g'];
        } elseif (str_contains($name, 'Cafe') || str_contains($name, 'Latte') || str_contains($name, 'Mocha') || str_contains($name, 'Macchiato') || str_contains($name, 'Dirty')) {
            $requirements[] = ['COFFEE', 10, 'g'];
            if (str_contains($name, 'Caramel')) {
                $requirements[] = ['CARAMEL', 20, 'ml'];
            }
        } else {
            $requirements[] = ['TEA', 10, 'g'];
        }

        if (str_contains($name, 'Creamy Frost')) {
            $requirements[] = ['WHIP', 20, 'g'];
        }

        return $requirements;
    }
}
