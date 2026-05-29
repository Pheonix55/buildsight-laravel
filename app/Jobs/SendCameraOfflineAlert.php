<?php

namespace App\Jobs;

use App\Mail\CameraOfflineAlert;
use App\Models\Camera;
use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendCameraOfflineAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $cameraId,
        public int $projectId,
    ) {
    }

    public function handle(): void
    {
        $camera = Camera::find($this->cameraId);
        $project = Project::find($this->projectId);

        if (!$camera || !$project) {
            Log::warning("[CameraOfflineAlert] camera or project no longer exists — skipping");
            return;
        }

        // Re-check: if camera recovered before the delay elapsed, don't alert
        if ($camera->status === 'online') {
            Log::info("[CameraOfflineAlert] camera '{$camera->name}' recovered before notify window — alert suppressed");
            return;
        }

        $alertEmail = $project->alert_email;
        if (!$alertEmail) {
            Log::warning("[CameraOfflineAlert] project '{$project->name}' has no alert_email — skipping");
            return;
        }

        Mail::to($alertEmail)->send(new CameraOfflineAlert($camera, $project));

        Log::info("[CameraOfflineAlert] alert sent to {$alertEmail} for camera '{$camera->name}' in project '{$project->name}'");
    }
}