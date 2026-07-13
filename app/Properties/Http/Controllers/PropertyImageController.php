<?php

namespace App\Properties\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Properties\Models\Property;
use App\Properties\Models\PropertyImage;
use App\Properties\Models\PropertyVideo;
use App\Properties\Services\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PropertyImageController extends Controller
{
    public function __construct(
        private readonly PropertyService $service,
    ) {}

    public function reorder(Request $request, Property $property): RedirectResponse
    {
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        $this->service->reorderImages($request->user(), $property, $data['order']);

        return back()->with('success', 'Image order updated.');
    }

    public function destroy(Request $request, Property $property, PropertyImage $image): RedirectResponse
    {
        $this->service->deleteImage($request->user(), $property, $image);

        return back()->with('success', 'Image removed.');
    }

    public function destroyVideo(Request $request, Property $property, PropertyVideo $video): RedirectResponse
    {
        $this->service->deleteVideo($request->user(), $property, $video);

        return back()->with('success', 'Video removed.');
    }
}
