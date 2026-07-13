<?php

namespace App\Inquiries\Services;

use App\Inquiries\Models\Inquiry;
use App\Inquiries\Repositories\InquiryRepositoryInterface;
use App\Models\User;
use App\Properties\Models\Property;

class InquiryService
{
    public function __construct(
        private readonly InquiryRepositoryInterface $inquiries,
    ) {}

    /**
     * Record a prospective buyer/renter inquiry against a property.
     *
     * @param  array<string, mixed>  $data
     */
    public function submit(Property $property, array $data, ?User $user = null): Inquiry
    {
        $data['property_id'] = $property->id;
        $data['user_id'] = $user?->id;
        $data['status'] = 'new';

        return $this->inquiries->create($data);
    }
}
