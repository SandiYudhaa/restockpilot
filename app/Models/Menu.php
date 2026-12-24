<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = ['user_id', 'name', 'selling_price'];

    public function user() { return $this->belongsTo(User::class); }
    public function recipes() { return $this->hasMany(MenuRecipe::class); }
    public function sales() { return $this->hasMany(SalesTransaction::class); }
}