<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesTransaction extends Model
{
    protected $fillable = [
        'user_id', 'menu_id', 'quantity_sold', 'total_revenue', 'sold_at',
    ];

    protected $casts = ['sold_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function menu() { return $this->belongsTo(Menu::class); }
}