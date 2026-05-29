<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Jobs\SendCameraOfflineAlert;
use App\Models\Agent;
use App\Models\Camera;
use App\Models\CameraStatus;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

use Illuminate\Support\Str;
class AgentController extends Controller
{
    /**
     * POST /api/agent/register   (public — no auth middleware)
     *
     * Called by the agent on first run.
     * Accepts project_code, creates/returns the agent token.
     * Agent saves the token into its own config.json automatically.
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'project_code' => 'required|string',
            'hostname' => 'nullable|string',
        ]);

        $project = Project::where('project_code', $request->project_code)
            ->where('status', 'active')
            ->first();

        if (!$project) {
            return response()->json(['error' => 'Invalid or inactive project code.'], 403);
        }

        // If agent already exists for this project return 409
        // so the agent knows to call /recover instead
        $existing = Agent::where('project_id', $project->id)->first();

        if ($existing) {
            return response()->json([
                'error' => 'Agent already registered for this project.',
                'agent_id' => $existing->agent_id,
            ], 409);
        }

        $agent = Agent::create([
            'company_id' => $project->company_id,
            'project_id' => $project->id,
            'agent_id' => 'proj_' . $project->id . '_' . \Str::slug($project->name),
            'name' => $project->name . ' Agent',
            'token' => bin2hex(random_bytes(32)),
            'hostname' => $request->hostname,
            'active' => true,
        ]);

        Log::info("Agent registered for project [{$project->name}] from host [{$request->hostname}]");

        return response()->json([
            'agent_id' => $agent->agent_id,
            'token' => $agent->token,
        ]);
    }

    /**
     * POST /api/agent/recover   (public — no auth middleware)
     *
     * Called when agent already exists (e.g. reinstall, token lost).
     * Returns the existing token.
     * Only works with a valid project_code — keeps it secure.
     */
    public function recover(Request $request): JsonResponse
    {
        $request->validate(['project_code' => 'required|string']);

        $project = Project::where('project_code', $request->project_code)->first();

        if (!$project) {
            return response()->json(['error' => 'Invalid project code.'], 403);
        }

        $agent = Agent::where('project_id', $project->id)
            ->where('active', true)
            ->first();

        if (!$agent) {
            return response()->json(['error' => 'No active agent found for this project.'], 404);
        }

        return response()->json([
            'agent_id' => $agent->agent_id,
            'token' => $agent->token,
        ]);
    }

    /**
     * GET /api/agent/cameras   (protected by AgentAuth middleware)
     *
     * Agent fetches its camera list on startup and every N minutes.
     */
    public function cameras(Request $request): JsonResponse
    {
        $agent = $request->input('_agent');

        // $cameras = Camera::where('project_id', $agent->project_id)
        //     ->where('agent_id', $agent->id)
        //     ->where('is_active', true)
        //     ->get()
        //     ->map(fn($cam) => [
        //         'id' => $cam->id,
        //         'name' => $cam->name,
        //         'ip' => $cam->ip_address,
        //         'http_port' => $cam->port,
        //         'rtsp_port' => $cam->rtsp_port ?? 554,
        //         'username' => $cam->username,
        //         'password' => $cam->password,
        //         'check_method' => $cam->check_method ?? 'rtsp_port',
        //         'enabled' => (bool) $cam->is_active,
        //     ]);
        $cameras = Camera::where('project_id', $agent->project_id)->get();
        return response()->json([
            'agent_id' => $agent->id,
            'cameras' => $cameras,
            'agent_proj_id' => $agent
        ]);
    }

    /**
     * POST /api/agent/camera-status   (protected by AgentAuth middleware)
     *
     * Agent pushes batch camera check results every 30s.
     */
    public function cameraStatus(Request $request): JsonResponse
    {
        $request->validate([
            'cameras' => 'required|array',
            'cameras.*.camera_id' => 'required|integer',
            'cameras.*.status' => 'required|in:online,offline',
            'cameras.*.latency_ms' => 'nullable|integer',
            'cameras.*.checked_at' => 'nullable|string',
        ]);

        $agent = $request->input('_agent');
        $cameras = $request->input('cameras');

        $agent->update(['last_seen_at' => now()]);

        $updated = 0;

        foreach ($cameras as $cam) {
            $camera = Camera::where('id', $cam['camera_id'])
                ->where('project_id', $agent->project_id)
                ->first();

            if (!$camera)
                continue;

            $prev = $camera->status;
            $newStatus = $cam['status'];
            $latency = $cam['latency_ms'] ?? 0;

            CameraStatus::create([
                'camera_id' => $camera->id,
                'project_id' => $agent->project_id,
                'status' => $newStatus,
                'latency_ms' => $latency,
                'checked_at' => $cam['checked_at'] ?? now(),
            ]);

            $camera->update([
                'status' => $newStatus,
                'latency_ms' => $latency,
                'last_seen_at' => now(),
            ]);

            if ($prev === 'online' && $newStatus === 'offline') {
                Log::warning("OFFLINE: [{$agent->project->name}] {$camera->name}");

                $notifyAfter = $agent->project->notify_after ?? 5; // fallback 5 mins

                SendCameraOfflineAlert::dispatch($camera->id, $agent->project_id)
                    ->delay(now()->addMinutes($notifyAfter));
            }

            if ($prev === 'offline' && $newStatus === 'online') {
                Log::info("ONLINE: [{$agent->project->name}] {$camera->name} recovered");
                // Optional: send recovery email here too
            }

            $updated++;
        }

        return response()->json(['success' => true, 'updated' => $updated]);
    }

    /**
     * POST /api/agent/heartbeat   (protected by AgentAuth middleware)
     */
    public function heartbeat(Request $request): JsonResponse
    {
        $agent = $request->input('_agent');
        $agent->update(['last_seen_at' => now(), 'version' => $request->input('version')]);
        return response()->json(['success' => true]);
    }
}