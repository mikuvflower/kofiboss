<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CupSize extends Model
{
    protected $fillable = ['name', 'capacity', 'price_adjustment', 'is_active'];
    protected function casts(): array { return ['price_adjustment' => 'decimal:2', 'is_active' => 'boolean']; }
}
