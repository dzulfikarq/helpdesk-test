<?php

use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::patch('auth/me', [AuthController::class, 'updateProfile']);

        Route::get('tickets', [TicketController::class, 'index']);
        Route::post('tickets', [TicketController::class, 'store']);
        Route::get('tickets/{ticket}', [TicketController::class, 'show']);
        Route::patch('tickets/{ticket}', [TicketController::class, 'update']);
        Route::patch('tickets/{ticket}/manage', [TicketController::class, 'manage']);
        Route::post('tickets/{ticket}/comments', [CommentController::class, 'store']);
        Route::post('tickets/{ticket}/attachments', [AttachmentController::class, 'store']);
        Route::get('tickets/{ticket}/attachments', [AttachmentController::class, 'index']);
        Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download']);

        Route::get('staff', [UserController::class, 'staff']);

        Route::prefix('admin')->group(function (): void {
            Route::get('users', [UserController::class, 'index']);
            Route::patch('users/{user}/role', [UserController::class, 'updateRole']);
        });
    });
});
