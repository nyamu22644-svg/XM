<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\TradingIntegrationController;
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
//Route::get('/forex', [ApiController::class, 'index'])->name('api.forex');
Route::middleware('auth:sanctum')->get('/chat-gpt/{id}',  [ApiController::class, 'index'])->withoutMiddleware(['auth:sanctum']);
Route::middleware('auth:sanctum')->get('/get/forex',  [ApiController::class, 'getForex'])->withoutMiddleware(['auth:sanctum']);
Route::middleware('auth:sanctum')->get('/post/forex',  [ApiController::class, 'postForex'])->withoutMiddleware(['auth:sanctum']);

Route::prefix('trading')->middleware('trading.service')->group(function () {
    Route::get('/eligibility/{crmCustomerRef}', [TradingIntegrationController::class, 'eligibility']);
    Route::get('/customers/{crmCustomerRef}/accounts', [TradingIntegrationController::class, 'accounts']);
    Route::post('/keycloak/link', [TradingIntegrationController::class, 'linkKeycloak']);
    Route::post('/keycloak/invitations', [TradingIntegrationController::class, 'createInvitation']);
    Route::post('/accounts', [TradingIntegrationController::class, 'createAccount']);
    Route::post('/accounts/{tradingAccountId}/balance-operations', [TradingIntegrationController::class, 'postBalance']);
});
//Route::get('/forex', 'ApiController@index')->name('api.forex');
//Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//    return $request->user();
//});
