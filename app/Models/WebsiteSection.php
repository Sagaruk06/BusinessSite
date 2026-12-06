<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteSection extends Model
{
    protected $fillable = ['key', 'position', 'content', 'is_user_edited'];

    protected function casts(): array
    {
        return ['content' => 'array', 'is_user_edited' => 'boolean'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(GeneratedSite::class, 'generated_site_id');
    }
}
