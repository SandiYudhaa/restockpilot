<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id', 'ingredient_id', 'order_packs',
        'total_base_qty', 'unit_price', 'subtotal',
    ];

    public function purchaseOrder() { return $this->belongsTo(PurchaseOrder::class); }
    public function ingredient() { return $this->belongsTo(Ingredient::class); }
}