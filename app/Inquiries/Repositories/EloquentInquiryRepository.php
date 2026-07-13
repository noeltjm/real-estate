<?php

namespace App\Inquiries\Repositories;

use App\Inquiries\Models\Inquiry;

class EloquentInquiryRepository implements InquiryRepositoryInterface
{
    public function create(array $attributes): Inquiry
    {
        return Inquiry::query()->create($attributes);
    }

    public function update(Inquiry $inquiry, array $attributes): Inquiry
    {
        $inquiry->update($attributes);

        return $inquiry->refresh();
    }
}
