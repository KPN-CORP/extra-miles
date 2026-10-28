<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\EmployeeApiController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\LiveContentController;
use App\Http\Controllers\Api\MdcTransactionController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\QuotesController;
use App\Http\Controllers\Api\SocialController;
use App\Http\Controllers\Api\SurveyVoteController;
use App\Http\Controllers\Api\VerifyController;
use App\Http\Controllers\Api\WellnessController;
use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::post('/login-api', [AuthApiController::class, 'login']);
Route::middleware('auth:apiuser')->get('/mdc-transactions', [MdcTransactionController::class, 'index']);
Route::middleware('auth:apiuser')->get('/employees', [EmployeeApiController::class, 'index']);

Route::get('auth-service', [AuthController::class, 'login']);

Route::middleware('auth:api')->get('/verify', VerifyController::class);

Route::middleware('auth.token')->group(function () {
    Route::get('/profile', [EmployeeController::class, 'profile']);
    Route::get('/events', [EventController::class, 'getEvents']);
    Route::get('/my-event', [EventController::class, 'myEvents']);
    Route::get('/evo', [EventController::class, 'getEvo']);
    Route::get('/evo/check-registration', [EventController::class, 'checkEvo']);
    Route::get('/events/{id}', [EventController::class, 'getEventDetails']);
    Route::post('/event-confirmation', [EventController::class, 'eventConfirmation']);
    Route::post('/event-attendance', [EventController::class, 'eventAttendance']);
    Route::get('/event-form/{id}', [EventController::class, 'getEventForm']);
    Route::get('/events/check-registration/{id}', [EventController::class, 'checkRegistration']);
    Route::post('/event-registration', [EventController::class, 'store']);
    Route::post('/event-registration-update', [EventController::class, 'update']);
    Route::post('/evo-registration', [EventController::class, 'storeEvo']);
    Route::post('/evo-registration-update', [EventController::class, 'updateEvo']);
    Route::get('/survey-vote', [SurveyVoteController::class, 'getSurveyVotes']);
    Route::get('/survey-vote/{id}', [SurveyVoteController::class, 'getSurveyVotesDetails']);
    Route::get('/survey-form/{id}', [SurveyVoteController::class, 'getSurveyForm']);
    Route::post('/survey', [SurveyVoteController::class, 'store']);
    Route::get('/voting-result/{id}', [SurveyVoteController::class, 'getVotingResult']);
    Route::get('/news', [NewsController::class, 'getNews']);
    Route::get('/news/{id}', [NewsController::class, 'getNewsDetails']);
    Route::post('/news/{id}/view', [NewsController::class, 'recordView']);
    Route::post('/news/{id}/like', [NewsController::class, 'like']);
    Route::delete('/news/{id}/like', [NewsController::class, 'unlike']);
    Route::get('/social', [SocialController::class, 'index']);
    Route::get('/quotes', [QuotesController::class, 'getQuotes']);
    Route::get('/banners', [BannerController::class, 'index']);
    Route::get('/live-content', [LiveContentController::class, 'getLiveContent']);

    // Wellness
    Route::get('/wellness/activities', [WellnessController::class, 'getActivities']);
    Route::get('/wellness/activities/{id}', [WellnessController::class, 'getActivityDetails']);
    Route::get('/wellness/my-registrations', [WellnessController::class, 'myRegistrations']);
    Route::post('/wellness/registrations', [WellnessController::class, 'register']);
    Route::post('/wellness/registrations/confirm', [WellnessController::class, 'confirm']);
    Route::post('/wellness/registrations/cancel', [WellnessController::class, 'cancel']);
    Route::post('/wellness/check-in', [WellnessController::class, 'checkIn']);
    Route::post('/wellness/feedback', [WellnessController::class, 'submitFeedback']);
});
