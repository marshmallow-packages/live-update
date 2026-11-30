<?php

use Illuminate\Support\Facades\Route;
use Marshmallow\LiveUpdate\Http\Controllers\LiveUpdateController;

/*
|--------------------------------------------------------------------------
| Field API Routes
|--------------------------------------------------------------------------
|
| These routes are loaded by the FieldServiceProvider. They are registered
| behind Nova's authentication and the `viewNova` gate. The controller
| authorizes every request against the resource and its field definitions.
|
*/

Route::post('/update/{resource}', [LiveUpdateController::class, 'update']);
Route::post('/run-action/{resource}/{resourceId}', [LiveUpdateController::class, 'runCopyableAction']);
Route::post('/listen/{resource}/{resourceId}', [LiveUpdateController::class, 'listen']);
