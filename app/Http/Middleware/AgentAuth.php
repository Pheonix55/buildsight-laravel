<?php

namespace App\Http\Middleware;

use App\Models\Agent;
use Closure;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Route;
/**
 * Protects agent API routes with a token check.
 *
 * Add to routes/api.php:
 *   Route::middleware('agent.auth')->group(function () {
 *       Route::post('/agent/camera-status', [AgentController::class, 'cameraStatus']);
 *       Route::post('/agent/heartbeat',     [AgentController::class, 'heartbeat']);
 *   });
 *
 * Register in bootstrap/app.php (Laravel 11) or Kernel.php (Laravel 10):
 *   'agent.auth' => \App\Http\Middleware\AgentAuth::class,
 */
class AgentAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('X-Agent-Token');

        if (!$token) {
            return response()->json(['error' => 'Missing agent token'], 401);
        }

        // Look up the agent by its token
        $agent = Agent::where('token', $token)->where('active', true)->first();

        if (!$agent) {
            return response()->json(['error' => 'Invalid agent token'], 403);
        }

        // Make the agent available to the request
        $request->merge(['_agent' => $agent]);

        return $next($request);
    }
}