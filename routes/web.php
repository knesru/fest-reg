<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['middleware' => ['web']], function () {
    Route::get('/welcome', 'WelcomePageController@showWelcome')->name('welcome');
    Route::get('/sorry', 'WelcomePageController@showSorry')->name('sorry');
    Route::get('/', 'RegController@step1')->name('reg.step1');
    Route::match(['get','post'],'/step2', 'RegController@step2')->name('reg.step2');
    Route::post('/store', 'RegController@store')->name('reg.store');
    Route::get('/karaoke', 'FestContestController@karaokeCreate')->name('contest.karaoke');
    Route::post('/karaoke', 'FestContestController@karaokeStore')->name('contest.karaoke.store');
    Route::get('/karaoke/thanks', 'FestContestController@karaokeThanks')->name('contest.karaoke.thanks');
    Route::get('/costume', 'FestContestController@costumeCreate')->name('contest.costume');
    Route::post('/costume', 'FestContestController@costumeStore')->name('contest.costume.store');
    Route::get('/costume/thanks', 'FestContestController@costumeThanks')->name('contest.costume.thanks');
    Route::get('/rally', 'RegController@rallyStep1')->name('reg.rally');
    Route::get('/rally/step1', 'RegController@rallyStep1')->name('reg.rally.step1');
    Route::get('/rally/congratulations', 'RegController@rally_congratulations')->name('reg.rally_congratulations');
    Route::match(['get','post'],'/rally/step2', 'RegController@rallyStep2')->name('reg.rally.step2');
    Route::post('/rally/store', 'RegController@rallyStore')->name('reg.rally.store');
    Route::get('/congratulations', 'RegController@congratulations')->name('reg.congratulations');
    Route::get('/agreement', 'InfoController@agreement')->name('info.agreement');
    Route::get('/faq', 'InfoController@photos')->name('info.photos');
    Route::post('/photos/upload', 'PhotoUploadController@upload')->name('photos.upload');
    Route::get('/photos/uploaded', 'PhotoUploadController@getUploaded')->name('photos.uploaded');
    Route::delete('/photos/delete', 'PhotoUploadController@delete')->name('photos.delete');
    Route::get('/mail/test/send-manual/{id_auto}', 'RegController@sendManualMail');
    Route::get('/letters', 'LettersPreviewController@show')->name('letters.preview');
});
