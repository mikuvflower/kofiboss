<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ingredient extends Model
{
    protected $fillable = ['name','sku','category','unit','minimum_stock','cost_per_unit','is_active'];
    protected function casts(): array { return ['minimum_stock'=>'decimal:3','cost_per_unit'=>'decimal:2','is_active'=>'boolean']; }
    public function inventory(): HasOne { return $this->hasOne(Inventory::class); }
}
