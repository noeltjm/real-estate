<?php

namespace App\Inquiries\Providers;

use App\Inquiries\Repositories\EloquentInquiryRepository;
use App\Inquiries\Repositories\InquiryRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class InquiryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InquiryRepositoryInterface::class, EloquentInquiryRepository::class);
    }
}
