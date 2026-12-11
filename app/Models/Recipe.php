<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    protected $fillable = ['product_id','cup_size_id','version','is_active'];
    protected function casts(): array { return ['is_active'=>'boolean','version'=>'integer']; }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function cupSize(): BelongsTo { return $this->belongsTo(CupSize::class); }
    public function ingredients(): HasMany { return $this->hasMany(RecipeIngredient::class); }
}
