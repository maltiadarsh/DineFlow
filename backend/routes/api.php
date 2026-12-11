<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\LoginController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Customer Registration
    |--------------------------------------------------------------------------
    */

    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:auth-register-start')
        ->name('auth.register');

    Route::post('/register/resend-otp', [RegisterController::class, 'resendOtp'])
        ->middleware('throttle:auth-register-resend')
        ->name('auth.register.resend-otp');

    Route::post('/register/verify-otp', [RegisterController::class, 'verifyOtp'])
        ->middleware('throttle:auth-register-verify')
        ->name('auth.register.verify-otp');


    /*
    |--------------------------------------------------------------------------
    | Mobile OTP Login
    |--------------------------------------------------------------------------
    */

    Route::post('/login/otp/request', [LoginController::class, 'requestOtp'])
        ->middleware('throttle:auth-login-request');

    Route::post('/login/otp/resend', [LoginController::class, 'resendOtp'])
        ->middleware('throttle:auth-login-resend');

    Route::post('/login/otp/verify', [LoginController::class, 'verifyOtp'])
        ->middleware('throttle:auth-login-verify');


    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [LoginController::class, 'logout'])
        ->middleware('auth:sanctum');


    /*
    |--------------------------------------------------------------------------
    | Health Check
    |--------------------------------------------------------------------------
    */

    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => 'DineFlow API is running',
            'data' => [
                'status' => 'healthy',
                'version' => '1.0.0',
            ],
        ], 200);
    });


    /*
    |--------------------------------------------------------------------------
    | CSRF Test
    |--------------------------------------------------------------------------
    */

    Route::post('/csrf-test', function () {
        return response()->json([
            'success' => true,
            'message' => 'CSRF validation successful',
        ], 200);
    });


    /*
    |--------------------------------------------------------------------------
    | Authenticated User
    |--------------------------------------------------------------------------
    */

    Route::get('/user', function (Request $request) {
        return response()->json(
            $request->user(),
            200
        );
    })->middleware('auth:sanctum');

});
