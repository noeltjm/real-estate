<?php

namespace Database\Seeders;

use App\Models\User;
use App\Properties\Models\Property;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);
        $admin->assignRole('admin');

        // A handful of agents, each with several listings.
        User::factory(3)
            ->create()
            ->each(function (User $agent): void {
                $agent->assignRole('agent');
                Property::factory(5)->create(['agent_id' => $agent->id]);
            });

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ])->assignRole('user');
    }
}
