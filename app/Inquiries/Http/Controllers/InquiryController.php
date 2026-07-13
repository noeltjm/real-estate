<?php

namespace App\Inquiries\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Inquiries\Http\Requests\StoreInquiryRequest;
use App\Inquiries\Services\InquiryService;
use App\Properties\Models\Property;
use Illuminate\Http\RedirectResponse;

class InquiryController extends Controller
{
    public function __construct(
        private readonly InquiryService $service,
    ) {}

    public function store(StoreInquiryRequest $request, Property $property): RedirectResponse
    {
        $this->service->submit($property, $request->validated(), $request->user());

        return back()->with('success', 'Your inquiry has been sent to the agent.');
    }
}
