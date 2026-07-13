<?php

namespace App\Analytics\Models;

use App\Properties\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageVisit extends Model
{
    protected $fillable = ['path', 'property_id', 'user_id', 'ip'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
