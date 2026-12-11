<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    protected $fillable = ['ingredient_id','user_id','type','quantity_change','balance_after','reason','reference_type','reference_id'];
    protected function casts(): array { return ['quantity_change'=>'decimal:3','balance_after'=>'decimal:3']; }
}
