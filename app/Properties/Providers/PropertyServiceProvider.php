<?php

namespace App\Properties\Providers;

use App\Properties\Repositories\EloquentPropertyRepository;
use App\Properties\Repositories\PropertyRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class PropertyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PropertyRepositoryInterface::class, EloquentPropertyRepository::class);
    }
}
