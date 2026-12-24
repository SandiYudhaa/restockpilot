<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'user_id', 'supplier_id', 'po_number', 'status',
        'total_cost', 'ai_reasoning', 'whatsapp_draft',
        'human_feedback', 'approved_at',
    ];

    protected $casts = ['approved_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function items() { return $this->hasMany(PurchaseOrderItem::class); }
}