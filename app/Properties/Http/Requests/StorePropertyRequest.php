<?php

namespace App\Properties\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Role-based access is enforced by route middleware (spatie).
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'images' => ['nullable', 'array', 'max:12'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // 5 MB each
            'videos' => ['nullable', 'array', 'max:5'],
            'videos.*' => ['mimetypes:video/mp4,video/webm,video/quicktime', 'max:65536'], // 64 MB each
            'video_links' => ['nullable', 'array', 'max:10'],
            'video_links.*' => ['nullable', 'url', 'max:2048'],
            'type' => ['required', Rule::in(['house', 'apartment', 'condo', 'land', 'commercial'])],
            'listing_type' => ['required', Rule::in(['sale', 'rent'])],
            'status' => ['required', Rule::in(['available', 'pending', 'sold', 'rented'])],
            'is_featured' => ['boolean'],
            'price' => ['required', 'numeric', 'min:0'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'zip' => ['required', 'string', 'max:20'],
            'bedrooms' => ['required', 'integer', 'min:0'],
            'bathrooms' => ['required', 'integer', 'min:0'],
            'area_sqft' => ['required', 'integer', 'min:0'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
