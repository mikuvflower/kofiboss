<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    protected $fillable = ['ingredient_id','quantity','last_movement_at'];
    protected function casts(): array { return ['quantity'=>'decimal:3','last_movement_at'=>'datetime']; }
    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
}
