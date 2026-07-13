<?php

namespace Tests\Feature;

use App\Models\User;
use App\Properties\Models\Property;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PropertyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guests_can_browse_listings(): void
    {
        Property::factory()->count(3)->create();

        $this->get('/properties')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Properties/Index')
                ->has('properties.data', 3));
    }

    public function test_featured_listings_appear_first(): void
    {
        // A newer non-featured listing and an older featured one.
        Property::factory()->create(['is_featured' => false, 'created_at' => now()->subDay()]);
        $featured = Property::factory()->create(['is_featured' => true, 'created_at' => now()->subWeek()]);

        $this->get('/properties')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('properties.data.0.id', $featured->id));
    }

    public function test_non_agents_cannot_open_the_create_screen(): void
    {
        $user = User::factory()->create();
        $user->assignRole('user');

        $this->actingAs($user)->get('/properties/create')->assertForbidden();
    }

    public function test_agents_can_create_a_listing(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        $payload = Property::factory()->make(['agent_id' => $agent->id])->toArray();

        $this->actingAs($agent)
            ->post('/properties', $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('properties', [
            'title' => $payload['title'],
            'agent_id' => $agent->id,
        ]);
    }

    public function test_agents_can_upload_multiple_images(): void
    {
        Storage::fake('public');
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        $payload = Property::factory()->make(['agent_id' => $agent->id])->toArray();
        $payload['images'] = [
            UploadedFile::fake()->create('a.jpg', 200, 'image/jpeg'),
            UploadedFile::fake()->create('b.png', 200, 'image/png'),
        ];

        $this->actingAs($agent)->post('/properties', $payload)->assertRedirect();

        $property = Property::latest('id')->first();
        $this->assertCount(2, $property->images);
        Storage::disk('public')->assertExists($property->images->first()->path);
    }

    public function test_agents_can_attach_videos_and_links(): void
    {
        Storage::fake('public');
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        $payload = Property::factory()->make(['agent_id' => $agent->id])->toArray();
        $payload['videos'] = [UploadedFile::fake()->create('tour.mp4', 1024, 'video/mp4')];
        $payload['video_links'] = ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', ''];

        $this->actingAs($agent)->post('/properties', $payload)->assertRedirect();

        $property = Property::latest('id')->first();
        $this->assertCount(2, $property->videos); // 1 file + 1 link (blank dropped)
        $this->assertTrue($property->videos->contains('kind', 'file'));
        $this->assertTrue($property->videos->contains('kind', 'link'));
    }

    public function test_agents_cannot_feature_listings_even_via_crafted_request(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        $payload = Property::factory()->make(['agent_id' => $agent->id])->toArray();
        $payload['is_featured'] = true; // attempt to self-feature

        $this->actingAs($agent)->post('/properties', $payload)->assertRedirect();

        $this->assertFalse((bool) Property::latest('id')->first()->is_featured);
    }

    public function test_admin_can_toggle_featured_via_endpoint(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $property = Property::factory()->create(['is_featured' => false]);

        $this->actingAs($admin)->put(route('properties.feature', $property))->assertRedirect();
        $this->assertTrue((bool) $property->fresh()->is_featured);

        $this->actingAs($admin)->put(route('properties.feature', $property))->assertRedirect();
        $this->assertFalse((bool) $property->fresh()->is_featured);
    }

    public function test_agents_cannot_use_the_feature_endpoint(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');
        $property = Property::factory()->create(['agent_id' => $agent->id, 'is_featured' => false]);

        $this->actingAs($agent)->put(route('properties.feature', $property))->assertForbidden();
        $this->assertFalse((bool) $property->fresh()->is_featured);
    }

    public function test_admins_can_feature_listings(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $property = Property::factory()->create(['agent_id' => $admin->id, 'is_featured' => false]);

        $payload = Property::factory()->make(['agent_id' => $admin->id])->toArray();
        $payload['is_featured'] = true;

        $this->actingAs($admin)->put("/properties/{$property->id}", $payload)->assertRedirect();

        $this->assertTrue((bool) $property->fresh()->is_featured);
    }

    public function test_an_agent_cannot_edit_another_agents_listing(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('agent');
        $property = Property::factory()->create(['agent_id' => $owner->id]);

        $intruder = User::factory()->create();
        $intruder->assignRole('agent');

        $this->actingAs($intruder)
            ->put("/properties/{$property->id}", Property::factory()->make()->toArray())
            ->assertForbidden();
    }

    public function test_owner_can_reorder_images(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');
        $property = Property::factory()->create(['agent_id' => $agent->id]);
        $a = $property->images()->create(['path' => 'p/a.jpg', 'disk' => 'public', 'sort_order' => 0]);
        $b = $property->images()->create(['path' => 'p/b.jpg', 'disk' => 'public', 'sort_order' => 1]);

        $this->actingAs($agent)
            ->put(route('properties.images.reorder', $property), ['order' => [$b->id, $a->id]])
            ->assertRedirect();

        $this->assertSame(0, $b->fresh()->sort_order);
        $this->assertSame(1, $a->fresh()->sort_order);
    }

    public function test_my_listings_shows_only_the_agents_own_properties(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');
        Property::factory()->count(2)->create(['agent_id' => $agent->id]);
        Property::factory()->create(); // someone else's

        $this->actingAs($agent)
            ->get(route('properties.mine'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Properties/Mine')
                ->has('properties.data', 2));
    }

    public function test_anyone_can_submit_an_inquiry(): void
    {
        $property = Property::factory()->create();

        $this->post("/properties/{$property->id}/inquiries", [
            'name' => 'Jane Buyer',
            'email' => 'jane@example.com',
            'message' => 'Is this still available?',
        ])->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'property_id' => $property->id,
            'email' => 'jane@example.com',
            'status' => 'new',
        ]);
    }
}
