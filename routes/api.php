<?php

use App\Http\Controllers\Api\WorkTaskResolutionReportController;
use Illuminate\Support\Facades\Route;

Route::get('/reports/work-tasks/resolutions', WorkTaskResolutionReportController::class);
