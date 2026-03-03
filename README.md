# Work Task Resolution Report

A Laravel 12 API that returns resolution types used by work tasks within a date range, grouped with counts.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed # optional — seeds example data
```

The app uses SQLite by default. No additional database setup is needed.

## Running Tests

```bash
php artisan test
```

## API

### `GET /api/reports/work-tasks/resolutions`

Returns resolution types with the number of matching work tasks in the given date range.

**Query parameters:**

| Param  | Required | Format       | Description        |
|--------|----------|--------------|--------------------|
| `from` | Yes      | `YYYY-MM-DD` | Start date (inclusive) |
| `to`   | Yes      | `YYYY-MM-DD` | End date (inclusive)   |

**Filtering rules:**

- Work tasks are filtered by `work_tasks.created_at` between `from` and `to`
- Work tasks whose call has a `stage` of `Draft` or `Archived` are excluded
- Work tasks with no resolution type (`resolution_type_id` is null) are excluded
- Resolution types with zero matching work tasks are omitted from the response

**Example request:**

```
GET /api/reports/work-tasks/resolutions?from=2025-01-01&to=2025-12-31
```

**Example response:**

```json
{
  "data": [
    {
      "id": 1,
      "name": "Fix Complete – Parts Collection Required",
      "description": "Parts to be collected from Site",
      "count": 9
    },
    {
      "id": 3,
      "name": "Awaiting Purchase Order from Customer",
      "description": null,
      "count": 4
    }
  ]
}
```

## Design Decisions

**`stage` column naming** — The brief's data model defines the column as `stage`, while the filtering requirement refers to it as "status". I followed the data model and named it `stage`.

**Response wrapper** — The example response in the brief uses a `resolution_types` key. I used Laravel's default `data` wrapper via API Resources, since the brief states the format does not need to be matched exactly, and this is the standard Laravel convention.

**`description` in response** — I included the `description` field in the response alongside `id`, `name`, and `count`. It adds useful context for consumers without extra queries.

**Lean controller** — The controller is kept minimal by separating concerns into three layers: a Form Request for validation, a Service for query logic, and an API Resource for response formatting. The controller just wires them together.

**Query approach** — The service queries from the `ResolutionType` side using `whereHas` + `withCount` with a shared filter closure. This means:
- Null `resolution_type_id` is excluded implicitly (no orphaned join)
- The filter logic is defined once and reused for both existence check and counting
- Only two efficient queries are executed regardless of data volume

**Invokable controller** — The endpoint has a single responsibility, so it uses an invokable controller rather than a resource controller with unused methods.

**Form Request validation** — Date validation is extracted to a dedicated `WorkTaskResolutionReportRequest`. The `to` date is validated as `after_or_equal:from` to prevent nonsensical ranges.

**Pest over PHPUnit** — The project ships with Pest pre-installed. Pest builds on PHPUnit but offers a more concise, expressive syntax that reduces boilerplate — no test classes or method naming conventions, just focused test closures. It's the standard testing framework in the Laravel ecosystem.

## Project Structure

```
app/
├── Http/
│   ├── Controllers/Api/
│   │   └── WorkTaskResolutionReportController.php
│   ├── Requests/Api/
│   │   └── WorkTaskResolutionReportRequest.php
│   └── Resources/Api/
│       └── ResolutionTypeReportResource.php
├── Models/
│   ├── Call.php
│   ├── ResolutionType.php
│   └── WorkTask.php
└── Services/
    └── WorkTaskResolutionReportService.php

database/
├── factories/
│   ├── CallFactory.php
│   ├── ResolutionTypeFactory.php
│   └── WorkTaskFactory.php
├── migrations/
│   ├── ..._create_resolution_types_table.php
│   ├── ..._create_calls_table.php
│   └── ..._create_work_tasks_table.php
└── seeders/
    └── WorkTaskSeeder.php

tests/Feature/Api/
└── WorkTaskResolutionReportTest.php  (13 tests)
```
