<?php

namespace App\Inquiries\Repositories;

use App\Inquiries\Models\Inquiry;

interface InquiryRepositoryInterface
{
    /** @param  array<string, mixed>  $attributes */
    public function create(array $attributes): Inquiry;

    /** @param  array<string, mixed>  $attributes */
    public function update(Inquiry $inquiry, array $attributes): Inquiry;
}
