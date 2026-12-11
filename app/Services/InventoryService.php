<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Inventory;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public function convertQuantity(float $quantity, string $fromUnit, string $toUnit): float
    {
        $from = strtolower(trim($fromUnit));
        $to = strtolower(trim($toUnit));
        if ($from === $to) return $quantity;

        $mass = ['g', 'kg'];
        $volume = ['ml', 'l'];
        if (in_array($from, $mass, true) && in_array($to, $mass, true)) {
            $grams = $from === 'kg' ? $quantity * 1000 : $quantity;
            return $to === 'kg' ? $grams / 1000 : $grams;
        }
        if (in_array($from, $volume, true) && in_array($to, $volume, true)) {
            $milliliters = $from === 'l' ? $quantity * 1000 : $quantity;
            return $to === 'l' ? $milliliters / 1000 : $milliliters;
        }
        throw new InvalidArgumentException("Cannot convert {$fromUnit} to {$toUnit}");
    }

    public function adjust(Ingredient $ingredient, float $change, int $userId, string $type, string $reason, ?string $referenceType = null, ?int $referenceId = null): void
    {
        $inventory = Inventory::query()->where('ingredient_id', $ingredient->id)->lockForUpdate()->firstOrFail();
        $newBalance = (float) $inventory->quantity + $change;
        if ($newBalance < 0) throw new InvalidArgumentException('Inventory cannot be negative.');
        $inventory->update(['quantity' => $newBalance, 'last_movement_at' => now()]);
        $ingredient->inventory()->update(['quantity' => $newBalance, 'last_movement_at' => now()]);
        \App\Models\InventoryMovement::create([
            'ingredient_id' => $ingredient->id,
            'user_id' => $userId,
            'type' => $type,
            'quantity_change' => $change,
            'balance_after' => $newBalance,
            'reason' => $reason,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);
    }
}
