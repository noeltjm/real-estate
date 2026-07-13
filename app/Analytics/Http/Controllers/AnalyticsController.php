<?php

namespace App\Analytics\Http\Controllers;

use App\Analytics\Services\AnalyticsService;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analytics,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Analytics', [
            'analytics' => $this->analytics->overview(),
        ]);
    }
}
