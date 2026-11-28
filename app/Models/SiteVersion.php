<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteVersion extends Model
{
    protected $fillable = ['site_id', 'content', 'note'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }
}
