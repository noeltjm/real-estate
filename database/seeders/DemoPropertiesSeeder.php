<?php

namespace Database\Seeders;

use App\Models\User;
use App\Properties\Models\Property;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class DemoPropertiesSeeder extends Seeder
{
    /** Top the catalog up to ~500 listings spread across agents. */
    public function run(int $target = 500): void
    {
        // Ensure roles exist (safe if already seeded).
        $this->callOnce(RolesAndPermissionsSeeder::class);

        // Make sure we have a pool of agents to own the listings.
        $agentIds = User::role('agent')->pluck('id');
        if ($agentIds->count() < 10) {
            User::factory(10 - $agentIds->count())
                ->create()
                ->each(fn (User $u) => $u->assignRole('agent'));
            $agentIds = User::role('agent')->pluck('id');
        }

        $toCreate = max(0, $target - Property::count());
        if ($toCreate === 0) {
            $this->command?->info('Catalog already at target; nothing to add.');

            return;
        }

        // Insert in chunks so memory stays flat for large counts.
        foreach (array_chunk(range(1, $toCreate), 100) as $batch) {
            Property::factory()
                ->count(count($batch))
                ->state(new Sequence(fn () => ['agent_id' => $agentIds->random()]))
                ->create();
        }

        $this->command?->info("Created {$toCreate} properties (total: ".Property::count().').');
    }
}
