<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Clarification extends Model
{
    protected $fillable = ['site_id', 'kind', 'field', 'question', 'options', 'answer', 'status'];

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
