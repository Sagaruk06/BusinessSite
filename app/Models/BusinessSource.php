<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessSource extends Model
{
    protected $fillable = ['url', 'type', 'status', 'extracted_text', 'metadata', 'extracted_at'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'extracted_at' => 'datetime'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
