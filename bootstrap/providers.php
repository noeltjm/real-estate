<?php

use App\Inquiries\Providers\InquiryServiceProvider;
use App\Properties\Providers\PropertyServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    PropertyServiceProvider::class,
    InquiryServiceProvider::class,
];
