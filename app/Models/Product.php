<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['category_id', 'name', 'sku', 'description', 'image', 'base_price', 'is_available', 'is_active'];
    protected function casts(): array
    {
        return ['base_price' => 'decimal:2', 'is_available' => 'boolean', 'is_active' => 'boolean'];
    }
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
    public function cupSizes(): BelongsToMany
    {
        return $this->belongsToMany(CupSize::class, 'product_cup_sizes')->withPivot('is_active')->withTimestamps();
    }
    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }
    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(Addon::class, 'product_addons')->withPivot('is_active')->withTimestamps();
    }
}
