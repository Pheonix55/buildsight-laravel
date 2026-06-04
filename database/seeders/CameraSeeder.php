<?php

namespace Database\Seeders;

use App\Models\Camera;
use App\Models\Project;
use Illuminate\Database\Seeder;

class CameraSeeder extends Seeder
{
    public function run(): void
    {
        $projects     = Project::all();
        $projectCount = $projects->count();
        $makes        = ['Hikvision', 'Dahua', 'Axis', 'Hanwha', 'Bosch'];
        $total        = 100;

        for ($cameraIndex = 0; $cameraIndex < $total; $cameraIndex++) {
            $project  = $projects[$cameraIndex % $projectCount];
            $make     = fake()->randomElement($makes);
            $lastSeen = fake()->boolean(80)
                ? fake()->dateTimeBetween('-7 days', 'now')
                : null;

            $status = match (true) {
                $lastSeen === null => 'unknown',
                $lastSeen > new \DateTime('-1 hour') => 'online',
                $lastSeen > new \DateTime('-24 hours') => 'degraded',
                default => 'offline',
            };

            Camera::create([
                'project_id'    => $project->id,
                'agent_id'      => null,
                'name'          => $make . ' Cam ' . str_pad($cameraIndex + 1, 3, '0', STR_PAD_LEFT),
                'ip_address'    => fake()->localIpv4(),
                'port'          => 80,
                'rtsp_port'     => 554,
                'username'      => 'admin',
                'password'      => 'admin123',
                'snapshot_url'  => null,
                'upload_method' => fake()->randomElement(['ftp', 'ftp', 'http', 'onvif']),
                'check_method'  => fake()->randomElement(['rtsp_port', 'ping', 'snapshot']),
                'is_active'     => fake()->boolean(85),
                'status'        => $status,
                'latency_ms'    => $status === 'online' ? fake()->numberBetween(5, 120) : 0,
                'last_seen_at'  => $lastSeen,
            ]);
        }
    }
}