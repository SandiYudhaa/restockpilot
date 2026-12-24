<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentActionLog extends Model
{
    protected $fillable = [
        'user_id', 'run_id', 'step_type', 'tool_name', 'payload', 'summary',
    ];

    protected $casts = ['payload' => 'array'];

    public function user() { return $this->belongsTo(User::class); }
}