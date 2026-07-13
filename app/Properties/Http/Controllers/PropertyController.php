<?php

namespace App\Properties\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Properties\Http\Requests\StorePropertyRequest;
use App\Properties\Http\Requests\UpdatePropertyRequest;
use App\Properties\Http\Resources\PropertyResource;
use App\Properties\Models\Property;
use App\Properties\Services\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function __construct(
        private readonly PropertyService $service,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only([
            'city', 'type', 'listing_type', 'status', 'min_price', 'max_price', 'bedrooms',
        ]);

        return Inertia::render('Properties/Index', [
            'properties' => PropertyResource::collection($this->service->list($filters)),
            'filters' => $filters,
        ]);
    }

    public function mine(Request $request): Response
    {
        $user = $request->user();

        // Admins manage the whole catalog (e.g. to feature any listing);
        // agents see only their own listings.
        $properties = $user->hasRole('admin')
            ? $this->service->list([])
            : $this->service->listForAgent($user);

        return Inertia::render('Properties/Mine', [
            'properties' => PropertyResource::collection($properties),
            'isAdminView' => $user->hasRole('admin'),
        ]);
    }

    public function show(int $property): Response
    {
        return Inertia::render('Properties/Show', [
            'property' => new PropertyResource($this->service->show($property)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Properties/Create');
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        $property = $this->service->create($request->user(), $request->validated());

        return to_route('properties.show', $property)->with('success', 'Listing created.');
    }

    public function edit(Property $property): Response
    {
        return Inertia::render('Properties/Edit', [
            'property' => new PropertyResource($property->load('images', 'videos')),
        ]);
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $property = $this->service->update($request->user(), $property, $request->validated());

        return to_route('properties.show', $property)->with('success', 'Listing updated.');
    }

    public function destroy(Request $request, Property $property): RedirectResponse
    {
        $this->service->delete($request->user(), $property);

        return to_route('properties.index')->with('success', 'Listing deleted.');
    }

    public function toggleFeatured(Request $request, Property $property): RedirectResponse
    {
        $property = $this->service->setFeatured($request->user(), $property, ! $property->is_featured);

        return back()->with('success', $property->is_featured ? 'Listing featured.' : 'Listing unfeatured.');
    }
}
