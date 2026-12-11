<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id','product_id','cup_size_id','product_name','unit_price','cup_adjustment','quantity','sugar_level','ice_level','special_instructions'];
    protected function casts(): array { return ['unit_price'=>'decimal:2','cup_adjustment'=>'decimal:2','quantity'=>'integer']; }
    public function addons(): HasMany { return $this->hasMany(OrderItemAddon::class); }
    public function usages(): HasMany { return $this->hasMany(OrderItemIngredientUsage::class); }
    public function cupSize(): BelongsTo { return $this->belongsTo(CupSize::class); }
}
