<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $fillable = [
        'user_id', 'name', 'unit', 'current_stock', 'min_threshold', 'shelf_life_days',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function supplierPrices() { return $this->hasMany(SupplierIngredient::class); }
    public function menuRecipes() { return $this->hasMany(MenuRecipe::class); }
}