<?php

namespace Tests\Feature;

use App\Analytics\Jobs\RecordPageVisitJob;
use App\Analytics\Models\PageVisit;
use App\Analytics\Services\AnalyticsService;
use App\Models\User;
use App\Properties\Models\Property;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_non_admins_cannot_view_analytics(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        $this->actingAs($agent)->get(route('analytics.index'))->assertForbidden();
    }

    public function test_admin_can_view_analytics(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('analytics.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Analytics')->has('analytics.totals'));
    }

    public function test_record_page_visit_job_persists_a_visit(): void
    {
        (new RecordPageVisitJob(['path' => 'properties', 'ip' => '203.0.113.5']))->handle();

        $this->assertDatabaseHas('page_visits', ['path' => 'properties', 'ip' => '203.0.113.5']);
    }

    public function test_overview_aggregates_hits_and_property_views(): void
    {
        $property = Property::factory()->create();

        PageVisit::create(['path' => 'properties', 'ip' => '1.1.1.1']);
        PageVisit::create(['path' => "properties/{$property->id}", 'property_id' => $property->id, 'ip' => '1.1.1.1']);
        PageVisit::create(['path' => "properties/{$property->id}", 'property_id' => $property->id, 'ip' => '2.2.2.2']);

        $overview = app(AnalyticsService::class)->overview();

        $this->assertSame(3, $overview['totals']['hits']);
        $this->assertSame(2, $overview['totals']['property_views']);
        $this->assertSame(2, $overview['totals']['unique_visitors']);
        $this->assertSame($property->id, $overview['top_properties'][0]['id']);
        $this->assertSame(2, $overview['top_properties'][0]['views']);
    }
}
