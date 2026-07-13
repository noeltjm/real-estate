<?php

use App\Analytics\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ProfileController;
use App\Inquiries\Http\Controllers\InquiryController;
use App\Inquiries\Models\Inquiry;
use App\Properties\Http\Controllers\PropertyController;
use App\Properties\Http\Controllers\PropertyImageController;
use App\Properties\Models\Property;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();
    $myListings = $user->properties();

    return Inertia::render('Dashboard', [
        'stats' => [
            'total_properties' => Property::count(),
            'my_listings' => (clone $myListings)->count(),
            'available' => (clone $myListings)->where('status', 'available')->count(),
            'inquiries' => Inquiry::whereIn(
                'property_id', (clone $myListings)->select('id')
            )->count(),
        ],
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Properties (Listings)
|--------------------------------------------------------------------------
| Public browsing is open; writes are gated by spatie role middleware.
*/
Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');

// Listing management — restricted to agents and admins via spatie middleware.
Route::middleware(['auth', 'role:agent|admin'])->group(function () {
    Route::get('/my-listings', [PropertyController::class, 'mine'])->name('properties.mine');
    Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
    Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
    Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->name('properties.edit');
    Route::put('/properties/{property}', [PropertyController::class, 'update'])->name('properties.update');
    Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');

    // Image management.
    Route::put('/properties/{property}/images/reorder', [PropertyImageController::class, 'reorder'])->name('properties.images.reorder');
    Route::delete('/properties/{property}/images/{image}', [PropertyImageController::class, 'destroy'])->name('properties.images.destroy');
    Route::delete('/properties/{property}/videos/{video}', [PropertyImageController::class, 'destroyVideo'])->name('properties.videos.destroy');
});

Route::get('/properties/{property}', [PropertyController::class, 'show'])->name('properties.show');

// Admin-only actions.
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::put('/properties/{property}/feature', [PropertyController::class, 'toggleFeatured'])->name('properties.feature');
});

// Anyone (guest or authenticated) may send an inquiry on a listing.
// Throttled to curb spam/abuse from this public endpoint.
Route::post('/properties/{property}/inquiries', [InquiryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('properties.inquiries.store');

require __DIR__.'/auth.php';
