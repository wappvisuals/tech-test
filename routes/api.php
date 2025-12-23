<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


/* api versioning */
$router->group(['prefix' => 'v1'], function () use ($router) {
    /* unauthenticated api goes here */

    /* required authentication api goes here */
    Route::middleware('auth:sanctum')->group(function () use ($router) {
        $router->get('applications', [App\Http\Controllers\ApplicationController::class, 'index']);
    });
});
