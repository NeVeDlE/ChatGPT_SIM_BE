<?php

use App\Http\Controllers\API\User\Auth\AuthApiController;
use App\Http\Controllers\API\User\Auth\EmailVerificationController;
use App\Http\Controllers\API\User\Auth\ForgotPasswordApiController;
use App\Http\Controllers\API\User\Roles\PermissionController;
use App\Http\Controllers\API\User\Roles\RoleController;
use App\Http\Controllers\API\User\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Chat\ChatController;
use App\Http\Controllers\API\Chat\MessageController;
use App\Http\Controllers\API\Chat\LLM\GenerationController;


/*============================================= Start-User ===========================================*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthApiController::class, 'register']);
    Route::post('/login', [AuthApiController::class, 'login']);

    Route::post('/forgot-password', [ForgotPasswordApiController::class, 'sendOtp'])->name('password.email');
    Route::post('/reset-password', [ForgotPasswordApiController::class, 'resetPassword'])->name('password.update');
    Route::post('/change-password', [AuthApiController::class, 'changePassword']);

    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])->name('verification.verify');
    Route::post('/send-email-verification-otp', [EmailVerificationController::class, 'sendOtp'])->name('email.sendOtp');

    Route::post('/password‑creation', [AuthApiController::class, 'completePasswordSetup']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/profile', [AuthApiController::class, 'profile']);
        Route::post('/update-profile', [AuthApiController::class, 'updateProfile']);

        Route::post('/change-password', [AuthApiController::class, 'changePassword']);

        //  Route::middleware('verified')->group(function () {
        Route::get('/user', [AuthApiController::class, 'profile']);
        Route::post('/logout', [AuthApiController::class, 'logout']);
        // });
    });
});
Route::middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('users', UserController::class);
    Route::post('/user/language', [UserController::class, 'updateLanguage']);
    Route::apiResource('roles', RoleController::class);
    Route::apiResource('permissions', PermissionController::class)->only('index', 'show');
});
/*============================================= End-User ===========================================*/

/*============================================= Star-Chat ===========================================*/
Route::middleware(['auth:sanctum'])->group(function () {
// Chats
    Route::get('chats', [ChatController::class, 'index']);
    Route::post('chats', [ChatController::class, 'store']);
    Route::get('chats/{chat}', [ChatController::class, 'show']);
    Route::PUT('chats/{chat}/rename', [ChatController::class, 'rename']);
    Route::post('chats/{chat}/archive', [ChatController::class, 'archive']);
    Route::delete('chats/{chat}', [ChatController::class, 'destroy']);

// Messages
    Route::get('chats/{chat}/messages', [MessageController::class, 'list']);
    Route::get('chats/{chat}/messages/tree', [MessageController::class, 'tree']);
    Route::post('chats/{chat}/messages', [MessageController::class, 'store']);
    Route::post('chats/{chat}/messages/{message}/edit', [MessageController::class, 'edit']);
    Route::post('chats/{chat}/messages/{message}/regenerate', [MessageController::class, 'regenerate']);
    Route::get('chats/{chat}/messages/{message}/path', [MessageController::class, 'pathToRoot']);
    Route::post('chats/{chat}/generate/stream', [GenerationController::class, 'stream']);

});
/*============================================= End-Chat ===========================================*/
