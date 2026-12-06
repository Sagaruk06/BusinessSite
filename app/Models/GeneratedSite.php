<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeneratedSite extends Model
{
    protected $fillable = ['template', 'slug', 'status', 'generation_metadata', 'published_at'];

    protected function casts(): array
    {
        return ['generation_metadata' => 'array', 'published_at' => 'datetime'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class);
    }
}
