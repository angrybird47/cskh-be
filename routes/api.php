<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\EmailCampaignController;
use App\Http\Controllers\Api\InsightController;
use App\Http\Controllers\Api\TierConfigController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
    
    Route::get('/customers', [CustomerController::class, 'index']);
    Route::post('/customers', [CustomerController::class, 'store']);
    Route::get('/customers/{customer}/insights', [InsightController::class, 'index']);
    Route::post('/customers/{customer}/insights', [InsightController::class, 'store']);
    Route::put('/customers/{customer}/process-outcome', [CustomerController::class, 'updateTouchpoints']);
    Route::patch('/customers/{customer}/tier', [CustomerController::class, 'updateTier']);
    Route::get('/customers/{customer}', [CustomerController::class, 'show']);
    Route::put('/customers/{customer}', [CustomerController::class, 'update']);
    Route::post('/customers/{customer}/bookings', [CustomerController::class, 'storeBooking']);
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy']);

    Route::get('/insight-sources', [InsightController::class, 'sources']);
    Route::put('/insights/{insight}', [InsightController::class, 'update']);
    Route::delete('/insights/{insight}', [InsightController::class, 'destroy']);

    Route::get('/tgc-credit-config', [TierConfigController::class, 'show']);
    Route::post('/tgc-credit-config', [TierConfigController::class, 'store']);
    Route::put('/tgc-credit-config', [TierConfigController::class, 'update']);
    Route::post('/tgc-credit-config/recalculate', [TierConfigController::class, 'recalculate']);

    Route::post('/email-campaigns', [EmailCampaignController::class, 'store']);
    Route::get('/email-campaigns/{emailCampaign}', [EmailCampaignController::class, 'show']);
    Route::post('/email-campaigns/{emailCampaign}/dispatch', [EmailCampaignController::class, 'dispatch']);
    Route::post('/email-campaigns/{emailCampaign}/retry', [EmailCampaignController::class, 'retry']);
});
