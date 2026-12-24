<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierIngredient extends Model
{
    protected $fillable = [
        'supplier_id', 'ingredient_id', 'unit_price', 'pack_size', 'min_order_qty',
    ];

    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function ingredient() { return $this->belongsTo(Ingredient::class); }
}