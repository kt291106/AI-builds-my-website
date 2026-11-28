<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Source extends Model
{
    protected $fillable = [
        'site_id', 'type', 'label', 'url', 'platform', 'path', 'mime', 'size',
        'status', 'extracted_text', 'meta', 'injection_flags', 'error',
    ];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'injection_flags' => 'array',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isImage(): bool
    {
        return $this->type === 'file' && str_starts_with((string) $this->mime, 'image/');
    }

    /** Sources whose content may be fed to the AI. */
    public function scopeUsable($query)
    {
        return $query->where('status', 'ok');
    }

    public function displayName(): string
    {
        return $this->label ?: ($this->url ?: ucfirst($this->type).' #'.$this->id);
    }
}
