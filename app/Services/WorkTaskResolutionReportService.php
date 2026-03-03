<?php

namespace App\Services;

use App\Models\ResolutionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WorkTaskResolutionReportService
{
    /**
     * @return Collection<int, ResolutionType>
     */
    public function getResolutionTypeCounts(string $from, string $to): Collection
    {
        $filter = function (Builder $query) use ($from, $to) {
            $query->whereBetween('work_tasks.created_at', [
                $from.' 00:00:00',
                $to.' 23:59:59',
            ])->whereHas('call', function (Builder $callQuery) {
                $callQuery->whereNull('stage')
                    ->orWhereNotIn('stage', ['Draft', 'Archived']);
            });
        };

        return ResolutionType::query()
            ->whereHas('workTasks', $filter)
            ->withCount(['workTasks' => $filter])
            ->get();
    }
}
