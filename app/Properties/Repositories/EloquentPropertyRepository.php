<?php

namespace App\Properties\Repositories;

use App\Properties\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentPropertyRepository implements PropertyRepositoryInterface
{
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        return Property::query()
            ->with(['agent:id,name', 'images', 'videos'])
            ->filter($filters)
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paginateForAgent(int $agentId, int $perPage = 12): LengthAwarePaginator
    {
        return Property::query()
            ->with('images')
            ->where('agent_id', $agentId)
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $id): ?Property
    {
        return Property::query()->with(['agent:id,name,email,phone', 'images', 'videos'])->find($id);
    }

    public function create(array $attributes): Property
    {
        return Property::query()->create($attributes);
    }

    public function update(Property $property, array $attributes): Property
    {
        $property->update($attributes);

        return $property->refresh();
    }

    public function delete(Property $property): void
    {
        $property->delete();
    }
}
