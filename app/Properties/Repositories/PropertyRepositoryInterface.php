<?php

namespace App\Properties\Repositories;

use App\Properties\Models\Property;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PropertyRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Property>
     */
    public function paginate(array $filters, int $perPage = 12): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, Property> */
    public function paginateForAgent(int $agentId, int $perPage = 12): LengthAwarePaginator;

    public function find(int $id): ?Property;

    /** @param  array<string, mixed>  $attributes */
    public function create(array $attributes): Property;

    /** @param  array<string, mixed>  $attributes */
    public function update(Property $property, array $attributes): Property;

    public function delete(Property $property): void;
}
