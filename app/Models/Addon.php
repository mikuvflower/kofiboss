<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Addon extends Model
{
    protected $fillable = ['name','description','selling_price','is_active'];
    protected function casts(): array { return ['selling_price'=>'decimal:2','is_active'=>'boolean']; }
    public function ingredients(): HasMany { return $this->hasMany(AddonIngredient::class); }
}
