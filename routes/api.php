<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\GetController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\Api\FileUploadController;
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

/*Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});*/
Route::post('login', [AuthController::class, 'login']);
Route::post('register', [AuthController::class, 'register']);
Route::post('validate-user', [AuthController::class, 'validateUser']);


Route::middleware('auth:sanctum')->group(function () {
    Route::get('user', function (Request $request) {
        return $request->user();
    });
    Route::post('/change-password', [PasswordController::class, 'changePassword']);
});

Route::get('/emailInsured', [GetController::class, 'getInsuredData']);
Route::get('/cases', [GetController::class, 'getCases']);
Route::get('/details', [GetController::class, 'getDetailsOfCase']);

Route::get('/documents-case', [GetController::class, 'getFilesbyCaseId']);


Route::get('/send-mail', [MailController::class, 'mailingOTP']);

Route::post('/forgot-password', [PasswordController::class, 'forgotPassword']);
Route::post('/reset-password', [PasswordController::class, 'resetPassword']);
Route::post('/download-files', [GetController::class, 'downloadFileClient']);
Route::post('/upload-file', [FileUploadController::class, 'uploadFileClient']);
Route::options('/upload-file', function () {
    return response()->json();
});
Route::get('/file-viewer', [GetController::class, 'downloadFileStage']);

//Messages
Route::get('/messaging', [GetController::class, 'getMessages']);
Route::post('/save-messages', [GetController::class, 'saveMessages']);

//Submitted Documents
Route::get('/submittedocs', [GetController::class, 'getFilesSummitedDocs']);
Route::post('/change-status', [GetController::class, 'changeStatusSubmmitedDocs']);

Route::post('/login/request-otp', [AuthController::class, 'requestLoginOtp']);
Route::post('/login/verify-otp',  [AuthController::class, 'verifyLoginOtp']);
