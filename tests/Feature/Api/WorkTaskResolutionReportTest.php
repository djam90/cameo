<?php

use App\Models\Call;
use App\Models\ResolutionType;
use App\Models\WorkTask;

test('it requires from and to query parameters', function () {
    $this->getJson('/api/reports/work-tasks/resolutions')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['from', 'to']);
});

test('it rejects invalid date formats', function () {
    $this->getJson('/api/reports/work-tasks/resolutions?from=not-a-date&to=also-not')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['from', 'to']);
});

test('it rejects to date before from date', function () {
    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-15&to=2025-06-01')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['to']);
});

test('it returns resolution types with counts grouped by resolution type', function () {
    $resolutionTypeA = ResolutionType::factory()->create(['name' => 'Fix Complete']);
    $resolutionTypeB = ResolutionType::factory()->create(['name' => 'Awaiting PO']);

    WorkTask::factory()->count(3)->create([
        'call_id' => Call::factory(),
        'resolution_type_id' => $resolutionTypeA->id,
        'created_at' => '2025-06-10',
    ]);

    WorkTask::factory()->count(2)->create([
        'call_id' => Call::factory(),
        'resolution_type_id' => $resolutionTypeB->id,
        'created_at' => '2025-06-12',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $resolutionTypeA->id, 'name' => 'Fix Complete', 'count' => 3])
        ->assertJsonFragment(['id' => $resolutionTypeB->id, 'name' => 'Awaiting PO', 'count' => 2]);
});

test('it filters work tasks by created_at within the date range', function () {
    $resolutionType = ResolutionType::factory()->create();

    WorkTask::factory()->create([
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-15',
    ]);

    WorkTask::factory()->create([
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-07-01',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment(['count' => 1]);
});

test('it excludes work tasks whose call has draft stage', function () {
    $resolutionType = ResolutionType::factory()->create();

    WorkTask::factory()->create([
        'call_id' => Call::factory()->draft(),
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-10',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('it excludes work tasks whose call has archived stage', function () {
    $resolutionType = ResolutionType::factory()->create();

    WorkTask::factory()->create([
        'call_id' => Call::factory()->archived(),
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-10',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('it excludes work tasks with null resolution type', function () {
    WorkTask::factory()->unresolved()->create([
        'created_at' => '2025-06-10',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('it returns the correct json structure', function () {
    $resolutionType = ResolutionType::factory()->create();

    WorkTask::factory()->create([
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-10',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                ['id', 'name', 'description', 'count'],
            ],
        ]);
});

test('it returns empty data when no work tasks match', function () {
    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertExactJson(['data' => []]);
});

test('it includes work tasks on the boundary dates', function () {
    $resolutionType = ResolutionType::factory()->create();

    WorkTask::factory()->create([
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-01 00:00:00',
    ]);

    WorkTask::factory()->create([
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-30 23:59:59',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonFragment(['count' => 2]);
});

test('it includes work tasks whose call has a null stage', function () {
    $resolutionType = ResolutionType::factory()->create();

    WorkTask::factory()->create([
        'call_id' => Call::factory()->state(['stage' => null]),
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-10',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment(['count' => 1]);
});

test('it does not count work tasks from excluded calls towards resolution type counts', function () {
    $resolutionType = ResolutionType::factory()->create();

    WorkTask::factory()->count(3)->create([
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-10',
    ]);

    WorkTask::factory()->create([
        'call_id' => Call::factory()->draft(),
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-10',
    ]);

    WorkTask::factory()->create([
        'call_id' => Call::factory()->archived(),
        'resolution_type_id' => $resolutionType->id,
        'created_at' => '2025-06-10',
    ]);

    $this->getJson('/api/reports/work-tasks/resolutions?from=2025-06-01&to=2025-06-30')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment(['count' => 3]);
});
