<?php

use Alta\Shared\Presentation\Http\HealthController;
use Illuminate\Support\Facades\Route;

// Module routes are registered by each ModuleServiceProvider under /v1/{audience}.
Route::middleware('audience:public')->get('v1/public/health', HealthController::class);
