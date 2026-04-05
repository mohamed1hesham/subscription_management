<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    require base_path('app/Modules/Plans/Routes/api.php');
    require base_path('app/Modules/Subscriptions/Routes/api.php');
});
