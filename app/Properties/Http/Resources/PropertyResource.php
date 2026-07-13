<?php

namespace App\Properties\Http\Resources;

use App\Properties\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PropertyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'cover_url' => $this->cover_url,
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url,
            ])),
            'videos' => $this->whenLoaded('videos', fn () => $this->videos->map(fn ($v) => [
                'id' => $v->id,
                'kind' => $v->kind,
                'src' => $v->src,
            ])),
            'type' => $this->type,
            'listing_type' => $this->listing_type,
            'status' => $this->status,
            'is_featured' => (bool) $this->is_featured,
            'price' => $this->price,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'zip' => $this->zip,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'area_sqft' => $this->area_sqft,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'agent' => $this->whenLoaded('agent', fn () => [
                'id' => $this->agent->id,
                'name' => $this->agent->name,
                'email' => $this->agent->email,
                'phone' => $this->agent->phone,
            ]),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
