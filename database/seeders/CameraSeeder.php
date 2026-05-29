<?php

namespace Database\Seeders;

use App\Models\Camera;
use App\Models\Project;
use App\Models\Agent;
use Illuminate\Database\Seeder;

class CameraSeeder extends Seeder
{
    public function run(): void
    {
        $projects = Project::all();

        // Distribute 50 cameras across projects (2-3 per project)
        $cameraIndex = 0;
        $total = 50;

        $makes = ['Hikvision', 'Dahua', 'Axis', 'Hanwha', 'Bosch'];

        while ($cameraIndex < $total) {
            foreach ($projects as $project) {
                if ($cameraIndex >= $total)
                    break;

                // 2-3 cameras per project
                $perProject = fake()->numberBetween(2, 3);

                for ($c = 0; $c < $perProject; $c++) {
                    if ($cameraIndex >= $total)
                        break;

                    $make = fake()->randomElement($makes);
                    $lastSeen = fake()->boolean(80)                         // 80% have been seen
                        ? fake()->dateTimeBetween('-7 days', 'now')
                        : null;

                    $status = match (true) {
                        $lastSeen === null => 'unknown',
                        $lastSeen > new \DateTime('-1 hour') => 'online',
                        $lastSeen > new \DateTime('-24 hours') => 'degraded',
                        default => 'offline',
                    };

                    // Optionally attach an agent if one exists for this project
                    $agent = Agent::where('project_id', $project->id)->first();

                    Camera::create([
                        'project_id' => $project->id,
                        'agent_id' => $agent?->id,
                        'name' => $make . ' Cam ' . str_pad($cameraIndex + 1, 3, '0', STR_PAD_LEFT),
                        'ip_address' => fake()->localIpv4(),
                        'port' => 80,
                        'rtsp_port' => 554,
                        'username' => 'admin',
                        'password' => 'admin123',
                        'snapshot_url' => null,
                        'upload_method' => fake()->randomElement(['ftp', 'ftp', 'http', 'onvif']),
                        'check_method' => fake()->randomElement(['rtsp_port', 'ping', 'snapshot']),
                        'is_active' => fake()->boolean(85),
                        'status' => $status,
                        'latency_ms' => $status === 'online' ? fake()->numberBetween(5, 120) : 0,
                        'last_seen_at' => $lastSeen,
                    ]);

                    $cameraIndex++;
                }
            }
        }
    }
}