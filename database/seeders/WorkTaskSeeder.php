<?php

namespace Database\Seeders;

use App\Models\Call;
use App\Models\ResolutionType;
use App\Models\WorkTask;
use Illuminate\Database\Seeder;

class WorkTaskSeeder extends Seeder
{
    public function run(): void
    {
        $resolutionTypes = collect([
            'Fix Complete – Parts Collection Required',
            'Further Diagnosis – Internal – 3rd Party Repair',
            'Awaiting Purchase Order from Customer',
            'Call on Hold at Customer\'s Request',
        ])->map(fn (string $name) => ResolutionType::factory()->create(['name' => $name]));

        // Active calls with resolved work tasks
        foreach ($resolutionTypes as $resolutionType) {
            WorkTask::factory()->count(fake()->numberBetween(1, 5))->create([
                'resolution_type_id' => $resolutionType->id,
            ]);
        }

        // Draft calls (excluded from reports)
        WorkTask::factory()->count(3)->create([
            'call_id' => Call::factory()->draft(),
            'resolution_type_id' => $resolutionTypes->random()->id,
        ]);

        // Archived calls (excluded from reports)
        WorkTask::factory()->count(2)->create([
            'call_id' => Call::factory()->archived(),
            'resolution_type_id' => $resolutionTypes->random()->id,
        ]);

        // Unresolved work tasks (excluded from reports)
        WorkTask::factory()->unresolved()->count(3)->create();
    }
}
