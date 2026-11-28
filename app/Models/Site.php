<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Site extends Model
{
    protected $fillable = [
        'business_name', 'city', 'slug', 'edit_token', 'status', 'stage', 'notes', 'category',
        'raw_facts', 'facts', 'content', 'warnings', 'last_error', 'built_without_ai', 'published_at',
    ];

    protected $attributes = ['status' => 'draft', 'stage' => 'new', 'built_without_ai' => false];

    protected function casts(): array
    {
        return [
            'raw_facts' => 'array',
            'facts' => 'array',
            'content' => 'array',
            'warnings' => 'array',
            'built_without_ai' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Site $site) {
            $site->edit_token ??= Str::random(40);
            $site->slug ??= static::uniqueSlug($site->business_name.' '.$site->city);
        });
    }

    public static function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'site';
        $slug = Str::limit($slug, 60, '');
        $candidate = $slug;
        $i = 2;
        while (static::where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    public function getRouteKeyName(): string
    {
        return 'edit_token';
    }

    public function sources(): HasMany
    {
        return $this->hasMany(Source::class);
    }

    public function clarifications(): HasMany
    {
        return $this->hasMany(Clarification::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SiteVersion::class)->latest();
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class)->latest('id');
    }

    public function openQuestions()
    {
        return $this->clarifications()->where('status', 'open')->orderBy('id');
    }

    public function images()
    {
        return $this->sources()->where('type', 'file')->where('mime', 'like', 'image/%')->orderBy('id');
    }

    public function publicUrl(): string
    {
        return route('public.show', $this->slug);
    }

    public function snapshot(string $note): void
    {
        if ($this->content) {
            $this->versions()->create(['content' => $this->content, 'note' => $note]);
        }
    }
}
