<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ChatbotMessageController;
use App\Http\Middleware\EnsureIsAdmin;
use App\Http\Middleware\EnsureIsFaculty;

Route::get('/v1/health', function () {
    return response()->json(['status' => 'ok']);
});

// PUBLIC AUTH ROUTES
Route::prefix('v1/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// PROTECTED ROUTES (Requires Token)
Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    
    // Auth Management
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/me', [AuthController::class, 'updateProfile']);

    // Read-Only Global Access (All authenticated users)
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::get('/announcements/{id}', [AnnouncementController::class, 'show']);
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{id}', [EventController::class, 'show']);
    Route::post('/events/{id}/rsvp', [EventController::class, 'rsvp']);
    
    // User-Specific Data
    Route::apiResource('schedules', ScheduleController::class);
    Route::apiResource('notifications', NotificationController::class);
    // Chatbot Routes
    Route::post('/chatbot', [\App\Http\Controllers\Api\V1\ChatbotMessageController::class, 'chat']);
    Route::get('/chatbot/history', [\App\Http\Controllers\Api\V1\ChatbotMessageController::class, 'history']);
    Route::apiResource('schedules', ScheduleController::class);
    Route::apiResource('notifications', NotificationController::class);

    // ADMIN ONLY (Announcements Write)
    Route::middleware(EnsureIsAdmin::class)->group(function () {
        Route::post('/announcements', [AnnouncementController::class, 'store']);
        Route::put('/announcements/{id}', [AnnouncementController::class, 'update']);
        Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy']);
        Route::post('/users', [AuthController::class, 'storeUser']);
    });

    // FACULTY OR ADMIN (Events Write)
    Route::middleware(EnsureIsFaculty::class)->group(function () {
        Route::post('/events', [EventController::class, 'store']);
        Route::put('/events/{id}', [EventController::class, 'update']);
        Route::delete('/events/{id}', [EventController::class, 'destroy']);
    });

    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
});