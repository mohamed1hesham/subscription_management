<?php

use App\Modules\Plans\Http\Controllers\PlanController;
use Illuminate\Support\Facades\Route;

Route::apiResource('plans', PlanController::class);
