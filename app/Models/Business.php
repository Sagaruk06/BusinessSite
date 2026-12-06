<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    protected $fillable = ['name', 'city', 'slug', 'phone', 'email', 'website_url', 'google_business_url', 'social_links', 'profile'];

    protected function casts(): array
    {
        return ['social_links' => 'array', 'profile' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(BusinessSource::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(BusinessFile::class);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(GeneratedSite::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(BusinessFact::class);
    }
}
