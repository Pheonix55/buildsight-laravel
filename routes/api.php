<?php

use App\Http\Controllers\AdminController;
use App\Http\Middleware\AgentAuth;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AgentController;

// Public — no token needed (agent uses project_code to get its token)
Route::post('/agent/register', [AgentController::class, 'register']);
Route::post('/agent/recover', [AgentController::class, 'recover']);

// Protected — requires X-Agent-Token header
Route::middleware(AgentAuth::class)->prefix('agent')->group(function () {
    Route::get('/cameras', [AgentController::class, 'cameras']);
    Route::post('/camera-status', [AgentController::class, 'cameraStatus']);
    Route::post('/heartbeat', [AgentController::class, 'heartbeat']);
});

