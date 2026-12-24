<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'user_id', 'name', 'whatsapp_number', 'lead_time_days', 'notes',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function catalogItems() { return $this->hasMany(SupplierIngredient::class); }
    public function purchaseOrders() { return $this->hasMany(PurchaseOrder::class); }
}