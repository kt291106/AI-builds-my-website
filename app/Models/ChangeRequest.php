<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChangeRequest extends Model
{
    protected $fillable = ['site_id', 'instruction', 'summary', 'operations', 'rejected', 'needs_info', 'status', 'error'];

    protected $attributes = ['status' => 'applied'];

    protected function casts(): array
    {
        return ['operations' => 'array', 'rejected' => 'array'];
    }
}
