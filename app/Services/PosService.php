<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosService
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function checkout(
        int $cashierId,
        array $items,
        array $payment,
        float $discount,
        ?string $idempotencyKey,
    ): Order {
        if ($idempotencyKey) {
            $existing = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing->load(['items.usages', 'items.addons', 'payment', 'cashier']);
            }
        }

        if ($discount > 0 && ! User::whereKey($cashierId)->where('role', 'owner')->exists()) {
            throw ValidationException::withMessages(['discount' => 'Only an owner can apply a discount.']);
        }

        if (empty($items)) {
            throw ValidationException::withMessages(['items' => 'Add at least one product.']);
        }

        return DB::transaction(function () use ($cashierId, $items, $payment, $discount, $idempotencyKey) {
            $subtotal = 0;
            $normalized = [];
            $deductions = [];

            foreach ($items as $row) {
                $quantity = (int) ($row['quantity'] ?? 1);
                if ($quantity < 1 || $quantity > 100) {
                    throw ValidationException::withMessages(['quantity' => 'Quantity must be between 1 and 100.']);
                }

                $product = Product::query()
                    ->whereKey($row['product_id'])
                    ->where('is_active', true)
                    ->where('is_available', true)
                    ->first();
                if (! $product) {
                    throw ValidationException::withMessages(['product' => 'A selected product is unavailable.']);
                }

                $cupSize = $product->cupSizes()
                    ->where('cup_sizes.id', $row['cup_size_id'])
                    ->wherePivot('is_active', true)
                    ->first();
                if (! $cupSize) {
                    throw ValidationException::withMessages(['cup_size' => 'The selected cup size is unavailable for '.$product->name.'.']);
                }

                $recipe = Recipe::query()
                    ->where('product_id', $product->id)
                    ->where('cup_size_id', $cupSize->id)
                    ->where('is_active', true)
                    ->latest('version')
                    ->with('ingredients.ingredient')
                    ->first();
                if (! $recipe) {
                    throw ValidationException::withMessages(['recipe' => 'The saved recipe for '.$product->name.' is no longer available.']);
                }

                $productName = $product->name;
                $unitPrice = (float) $product->base_price;
                $cupAdjustment = (float) $cupSize->price_adjustment;
                $lineSubtotal = ($unitPrice + $cupAdjustment) * $quantity;
                $addonRows = [];

                foreach (array_unique(array_map('intval', $row['addon_ids'] ?? [])) as $addonId) {
                    $addon = $product->addons()
                        ->where('addons.id', $addonId)
                        ->wherePivot('is_active', true)
                        ->with('ingredients.ingredient')
                        ->first();
                    if (! $addon) {
                        throw ValidationException::withMessages(['addons' => 'A selected add-on is unavailable for '.$productName.'.']);
                    }

                    $addonIngredients = $addon->ingredients;
                    $addonPrice = (float) $addon->selling_price;
                    $addonRows[] = [
                        'model' => $addon,
                        'name' => $addon->name,
                        'price' => $addonPrice,
                        'ingredients' => $addonIngredients,
                    ];
                    $lineSubtotal += $addonPrice * $quantity;
                }

                $subtotal += $lineSubtotal;
                $normalized[] = [
                    'product' => $product,
                    'product_name' => $productName,
                    'unit_price' => $unitPrice,
                    'cup_size' => $cupSize,
                    'cup_size_name' => $cupSize->name,
                    'cup_adjustment' => $cupAdjustment,
                    'recipe' => $recipe,
                    'quantity' => $quantity,
                    'addon_rows' => $addonRows,
                    'row' => $row,
                ];

                foreach ($recipe->ingredients as $recipeIngredient) {
                    $this->addDeduction($deductions, $recipeIngredient->ingredient, (float) $recipeIngredient->quantity * $quantity, $recipeIngredient->unit, 'base_recipe');
                }
                foreach ($addonRows as $addonRow) {
                    foreach ($addonRow['ingredients'] as $addonIngredient) {
                        $this->addDeduction($deductions, $addonIngredient->ingredient, (float) $addonIngredient->quantity * $quantity, $addonIngredient->unit, 'add_on');
                    }
                }
            }

            $discount = max(0, min((float) $discount, $subtotal));
            $total = round($subtotal - $discount, 2);

            $missing = [];
            foreach ($deductions as $ingredientId => &$requirement) {
                $inventory = Inventory::where('ingredient_id', $ingredientId)->lockForUpdate()->first();
                if (! $inventory) {
                    $missing[] = [
                        'ingredient' => $requirement['ingredient']->name,
                        'required' => number_format($requirement['quantity'], 3, '.', ''),
                        'available' => '0',
                        'unit' => $requirement['unit'],
                    ];
                    continue;
                }

                $available = $this->inventory->convertQuantity((float) $inventory->quantity, $inventory->ingredient->unit, $requirement['unit']);
                $needed = $requirement['quantity'];
                if ($available + 1e-9 < $needed) {
                    $missing[] = [
                        'ingredient' => $requirement['ingredient']->name,
                        'required' => number_format($needed, 3, '.', ''),
                        'available' => number_format($available, 3, '.', ''),
                        'unit' => $requirement['unit'],
                    ];
                }
            }
            unset($requirement);

            if ($missing) {
                throw ValidationException::withMessages(['inventory' => 'Insufficient inventory: '.json_encode($missing)]);
            }

            $shiftId = Shift::where('user_id', $cashierId)->where('status', 'open')->latest('opened_at')->value('id');

            $order = Order::create([
                'order_number' => 'KB-'.now()->format('Ymd-His').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                'cashier_id' => $cashierId,
                'shift_id' => $shiftId,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($normalized as $line) {
                $orderItem = $order->items()->create([
                    'product_id' => $line['product']->id,
                    'cup_size_id' => $line['cup_size']->id,
                    'product_name' => $line['product_name'],
                    'unit_price' => $line['unit_price'],
                    'cup_adjustment' => $line['cup_adjustment'],
                    'quantity' => $line['quantity'],
                    'sugar_level' => $line['row']['sugar_level'] ?? null,
                    'ice_level' => $line['row']['ice_level'] ?? null,
                    'special_instructions' => $line['row']['special_instructions'] ?? null,
                ]);
                foreach ($line['addon_rows'] as $addonRow) {
                    $orderItem->addons()->create([
                        'addon_id' => $addonRow['model']->id,
                        'addon_name' => $addonRow['name'],
                        'selling_price' => $addonRow['price'],
                    ]);
                }
                foreach ($line['recipe']->ingredients as $recipeIngredient) {
                    $orderItem->usages()->create([
                        'ingredient_id' => $recipeIngredient->ingredient_id,
                        'quantity' => $this->inventory->convertQuantity((float) $recipeIngredient->quantity * $line['quantity'], $recipeIngredient->unit, $recipeIngredient->ingredient->unit),
                        'unit' => $recipeIngredient->ingredient->unit,
                        'source' => 'base_recipe',
                    ]);
                }
                foreach ($line['addon_rows'] as $addonRow) {
                    foreach ($addonRow['ingredients'] as $addonIngredient) {
                        $orderItem->usages()->create([
                            'ingredient_id' => $addonIngredient->ingredient_id,
                            'quantity' => $this->inventory->convertQuantity((float) $addonIngredient->quantity * $line['quantity'], $addonIngredient->unit, $addonIngredient->ingredient->unit),
                            'unit' => $addonIngredient->ingredient->unit,
                            'source' => 'add_on',
                        ]);
                    }
                }
            }

            foreach ($deductions as $ingredientId => $requirement) {
                $ingredient = $requirement['ingredient'];
                $inventory = Inventory::where('ingredient_id', $ingredientId)->lockForUpdate()->firstOrFail();
                $deductInInventoryUnit = $this->inventory->convertQuantity($requirement['quantity'], $requirement['unit'], $ingredient->unit);
                $balance = (float) $inventory->quantity - $deductInInventoryUnit;
                $inventory->update(['quantity' => $balance, 'last_movement_at' => now()]);
                InventoryMovement::create([
                    'ingredient_id' => $ingredientId,
                    'user_id' => $cashierId,
                    'type' => 'sale',
                    'quantity_change' => -$deductInInventoryUnit,
                    'balance_after' => $balance,
                    'reason' => 'POS sale '.$order->order_number,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                ]);
            }

            $method = strtolower((string) ($payment['method'] ?? 'cash'));
            $amountReceived = (float) ($payment['amount_received'] ?? $total);
            $reference = $payment['reference'] ?? null;
            if ($method === 'cash' && $amountReceived < $total) {
                throw ValidationException::withMessages(['amount_received' => 'Cash received is less than the total amount.']);
            }
            if ($method === 'gcash' && ! $reference) {
                throw ValidationException::withMessages(['reference' => 'GCash payment reference is required.']);
            }
            $status = $method === 'gcash' ? 'pending' : 'confirmed';
            $order->payment()->create([
                'method' => $method,
                'status' => $status,
                'amount' => $total,
                'amount_received' => $amountReceived,
                'change' => $method === 'cash' ? max(0, $amountReceived - $total) : 0,
                'reference' => $reference,
                'paid_at' => $status === 'confirmed' ? now() : null,
            ]);
            $order->update(['status' => 'completed']);

            return $order->load(['items.usages', 'items.addons', 'payment', 'cashier']);
        });
    }

    private function addDeduction(array &$deductions, $ingredient, float $quantity, string $unit, string $source): void
    {
        $quantityInIngredientUnit = $this->inventory->convertQuantity($quantity, $unit, $ingredient->unit);
        if (! isset($deductions[$ingredient->id])) {
            $deductions[$ingredient->id] = [
                'ingredient' => $ingredient,
                'quantity' => 0,
                'unit' => $ingredient->unit,
                'source' => $source,
            ];
        }
        $deductions[$ingredient->id]['quantity'] += $quantityInIngredientUnit;
    }
}
