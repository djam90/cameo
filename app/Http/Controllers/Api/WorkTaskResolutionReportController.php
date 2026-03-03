<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\WorkTaskResolutionReportRequest;
use App\Http\Resources\Api\ResolutionTypeReportResource;
use App\Services\WorkTaskResolutionReportService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkTaskResolutionReportController extends Controller
{
    public function __invoke(
        WorkTaskResolutionReportRequest $request,
        WorkTaskResolutionReportService $service,
    ): AnonymousResourceCollection {
        $resolutionTypes = $service->getResolutionTypeCounts(
            $request->validated('from'),
            $request->validated('to'),
        );

        return ResolutionTypeReportResource::collection($resolutionTypes);
    }
}
