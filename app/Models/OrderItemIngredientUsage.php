<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemIngredientUsage extends Model
{
    protected $fillable = ['order_item_id','ingredient_id','quantity','unit','source'];
    protected function casts(): array { return ['quantity'=>'decimal:3']; }
    public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class); }
}
