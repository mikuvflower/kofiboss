<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    protected $fillable = ['ingredient_id','user_id','type','quantity','reason'];
    protected function casts(): array { return ['quantity'=>'decimal:3']; }
}
