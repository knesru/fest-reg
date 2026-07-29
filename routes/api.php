<?php

use Illuminate\Http\Request;
use App\Http\Controllers\TelegramWebhookController;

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

//Route::middleware('auth:api')->get('/user', function (Request $request) {
//    return $request->user();
//});

// Telegram webhook route
Route::match(['get','post'],'/telegram/webhook', 'TelegramWebhookController@handle');
Route::get('/telegram/infofghfghfgh','TelegramWebhookController@info');

Route::post('zhiguli-mail/dispatch', 'ZhiguliMailWebhookController@webhook');
