<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessFile extends Model
{
    protected $fillable = ['business_source_id', 'disk', 'path', 'original_name', 'mime_type', 'size', 'kind'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(BusinessSource::class, 'business_source_id');
    }
}
