<?php

namespace App\Properties\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PropertyVideo extends Model
{
    protected $fillable = ['property_id', 'kind', 'path', 'url', 'disk', 'sort_order'];

    protected $appends = ['src'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /** Playable source: storage URL for uploads, the raw link otherwise. */
    public function getSrcAttribute(): ?string
    {
        return $this->kind === 'file' && $this->path
            ? Storage::disk($this->disk)->url($this->path)
            : $this->url;
    }
}
