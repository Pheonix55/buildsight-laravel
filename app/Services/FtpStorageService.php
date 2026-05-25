<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FtpStorageService
{
    protected string $disk;
    protected string $localDisk = 'public';

    public function __construct()
    {
        $this->disk = 'ftp_buildsight';
    }

    /**
     * List all images in a camera directory on FTP
     */
    public function listCameraImages(string $camera = '', ?Carbon $date = null): array
    {
        try {
            $path = $this->buildPath($camera, $date);
            $files = Storage::disk($this->disk)->files($path);

            return collect($files)
                ->filter(fn($f) => preg_match('/\.(jpg|jpeg|png|webp)$/i', $f))
                ->map(fn($f) => [
                    'path' => $f,
                    'filename' => basename($f),
                    'url' => $this->getTemporaryUrl($f),
                    'timestamp' => $this->extractTimestamp(basename($f)),
                    'size' => Storage::disk($this->disk)->size($f),
                ])
                ->sortBy('timestamp')
                ->values()
                ->toArray();
        } catch (\Exception $e) {
            Log::error('FTP listCameraImages failed', ['error' => $e->getMessage(), 'camera' => $camera]);
            return [];
        }
    }

    /**
     * List available cameras (subdirectories)
     */
    public function listCameras(): array
    {
        try {
            $dirs = Storage::disk($this->disk)->directories('');
            return collect($dirs)->map(fn($d) => [
                'id' => $d,
                'label' => 'Camera ' . strtoupper(basename($d)),
            ])->values()->toArray();
        } catch (\Exception $e) {
            Log::error('FTP listCameras failed', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Download a single image from FTP to local storage
     */
    public function cacheImageLocally(string $ftpPath): ?string
    {
        $localPath = 'buildsight/cache/' . md5($ftpPath) . '_' . basename($ftpPath);

        if (Storage::disk($this->localDisk)->exists($localPath)) {
            return Storage::disk($this->localDisk)->url($localPath);
        }

        try {
            $contents = Storage::disk($this->disk)->get($ftpPath);
            Storage::disk($this->localDisk)->put($localPath, $contents);
            return Storage::disk($this->localDisk)->url($localPath);
        } catch (\Exception $e) {
            Log::error('FTP cacheImageLocally failed', ['path' => $ftpPath, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Fetch a batch of images for timelapse (evenly sampled)
     */
    public function fetchTimelapseFrames(string $camera, ?Carbon $date = null, int $maxFrames = 60): array
    {
        $all = $this->listCameraImages($camera, $date);

        if (count($all) <= $maxFrames) {
            return $all;
        }

        // Evenly sample frames
        $step = count($all) / $maxFrames;
        $frames = [];
        for ($i = 0; $i < $maxFrames; $i++) {
            $frames[] = $all[(int) round($i * $step)];
        }
        return $frames;
    }

    /**
     * Get images at a specific hour for side-by-side comparison
     */
    public function getComparisonImages(string $camera, Carbon $dateA, Carbon $dateB): array
    {
        $imagesA = $this->listCameraImages($camera, $dateA);
        $imagesB = $this->listCameraImages($camera, $dateB);

        // Pick the closest image to noon for each day as representative
        $pick = function (array $images, Carbon $day): ?array {
            $noon = $day->copy()->setTime(12, 0, 0)->timestamp;
            return collect($images)
                ->sortBy(fn($img) => abs(($img['timestamp'] ?? 0) - $noon))
                ->first();
        };

        return [
            'a' => $pick($imagesA, $dateA),
            'b' => $pick($imagesB, $dateB),
            'all_a' => $imagesA,
            'all_b' => $imagesB,
        ];
    }

    /**
     * Build the FTP subdirectory path
     */
    protected function buildPath(string $camera, ?Carbon $date): string
    {
        $parts = array_filter([$camera, $date?->format('Y/m/d')]);
        return implode('/', $parts);
    }

    /**
     * Extract a UNIX timestamp from filenames like 20240523_143501.jpg
     */
    protected function extractTimestamp(string $filename): int
    {
        // Pattern: YYYYMMDD_HHMMSS
        if (preg_match('/(\d{8})_(\d{6})/', $filename, $m)) {
            try {
                return Carbon::createFromFormat('Ymd_His', $m[1] . '_' . $m[2])->timestamp;
            } catch (\Exception) {
            }
        }
        // Fallback: unix timestamp in filename
        if (preg_match('/(\d{10})/', $filename, $m)) {
            return (int) $m[1];
        }
        return 0;
    }

    /**
     * Return a proxied URL for an FTP file (via our own controller)
     */
    protected function getTemporaryUrl(string $path): string
    {
        return route('buildsight.image', ['path' => base64_encode($path)]);
    }
}
