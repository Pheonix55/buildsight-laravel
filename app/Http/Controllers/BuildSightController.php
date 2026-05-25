<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Storage as StorageModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
class BuildSightController extends Controller
{
    protected function bootFtpDisk(): ?StorageModel
    {
        $setting = StorageModel::first();

        if (!$setting) {
            Log::error('BuildSight FTP boot failed: no storage record found in DB');
            return null;
        }

        Log::debug('BuildSight FTP boot', [
            'host' => $setting->ip,
            'user' => $setting->username,
            'root' => $setting->path,
        ]);

        Config::set('filesystems.disks.ftp_buildsight', [
            'driver' => 'ftp',
            'host' => $setting->ip,
            'username' => $setting->username,
            'password' => $setting->password,
            'port' => 21,
            'path' => $setting->path,
            'root' => '',
            'passive' => true,
            'ssl' => false,
            'timeout' => 120,
        ]);

        return $setting;
    }

    public function index()
    {
        $projects = Project::all();
        return view('company.camera_images.index', compact('projects'));
    }

    // public function apiBrowse(Request $request)
    // {
    //     $setting = $this->bootFtpDisk();

    //     if (!$setting) {
    //         return response()->json(['error' => 'FTP not configured — no storage record in DB'], 500);
    //     }

    //     $projectId = $request->input('project_id');
    //     $project = Project::find($projectId);

    //     if (!$project) {
    //         Log::warning('BuildSight apiBrowse: project not found', ['project_id' => $projectId]);
    //         return response()->json(['error' => 'Project not found', 'project_id' => $projectId], 404);
    //     }

    //     if (!$project->ftp_folder) {
    //         Log::warning('BuildSight apiBrowse: project has no ftp_folder', ['project_id' => $projectId]);
    //         return response()->json(['error' => 'Project has no FTP folder configured', 'project_id' => $projectId], 422);
    //     }

    //     $subPath = $request->input('path', '');
    //     $base = rtrim($setting->path, '/') . '/' . ltrim($project->ftp_folder, '/');
    //     $scanPath = $setting->path . '/' . $project->ftp_folder;

    //     $cacheKey = 'buildsight.browse.' . md5($projectId . '|' . $scanPath);
    //     try {

    //         $payload = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($setting, $project, $projectId, $scanPath) {

    //             $rawDirs = Storage::disk('ftp_buildsight')->directories($scanPath);

    //             $dirs = collect($rawDirs)->map(fn($d) => [
    //                 'type' => 'folder',
    //                 'name' => basename($d),
    //                 'path' => $d,
    //             ])->values()->toArray();  // ← toArray()

    //             $rawFiles = Storage::disk('ftp_buildsight')->files($scanPath);

    //             $files = collect($rawFiles)
    //                 ->filter(fn($f) => preg_match('/\.(jpg|jpeg|png|webp)$/i', $f))
    //                 ->map(fn($f) => [
    //                     'type' => 'image',
    //                     'name' => basename($f),
    //                     'path' => $f,
    //                     'url' => route('company.image.serve', ['path' => base64_encode($f)]),
    //                     'size' => $this->formatBytes(Storage::disk('ftp_buildsight')->size($f)),
    //                     'timestamp' => $this->extractTimestamp(basename($f)),
    //                     'modified' => Storage::disk('ftp_buildsight')->lastModified($f),
    //                 ])
    //                 ->sortBy('timestamp')
    //                 ->values()->toArray();  // ← toArray()

    //             return [
    //                 'path' => $scanPath,
    //                 'full_path' => $scanPath,
    //                 'folders' => $dirs,
    //                 'images' => $files,
    //                 'total' => count($dirs) + count($files),
    //             ];
    //         });
    //     } catch (\Exception $e) {
    //         Log::error('BuildSight FTP browse failed', [
    //             'project_id' => $projectId,
    //             'scan_path' => $scanPath,
    //             'error' => $e->getMessage(),
    //         ]);
    //     }
    //     return response()->json($payload);
    // }


    public function apiBrowse(Request $request)
    {
        $setting = $this->bootFtpDisk();

        if (!$setting) {
            return response()->json(['error' => 'FTP not configured — no storage record in DB'], 500);
        }

        $projectId = $request->input('project_id');
        $project = Project::find($projectId);

        if (!$project) {
            Log::warning('BuildSight apiBrowse: project not found', ['project_id' => $projectId]);
            return response()->json(['error' => 'Project not found', 'project_id' => $projectId], 404);
        }

        if (!$project->ftp_folder) {
            Log::warning('BuildSight apiBrowse: project has no ftp_folder', ['project_id' => $projectId]);
            return response()->json(['error' => 'Project has no FTP folder configured', 'project_id' => $projectId], 422);
        }

        $subPath = $request->input('path', '');
        $base = rtrim($setting->path, '/') . '/' . ltrim($project->ftp_folder, '/');
        // $scanPath = $subPath ? $base . '/' . ltrim($subPath, '/') : $base;
        $scanPath = $setting->path . '/' . $project->ftp_folder;
        Log::debug('BuildSight apiBrowse scan', [
            'project_id' => $projectId,
            'ftp_folder' => $project->ftp_folder,
            'setting_path' => $setting->path,
            'sub_path' => $subPath,
            'base' => $base,
            'scan_path' => $scanPath,
        ]);

        try {
            $rawDirs = Storage::disk('ftp_buildsight')->directories($scanPath);

            $dirs = collect($rawDirs)->map(fn($d) => [
                'type' => 'folder',
                'name' => basename($d),
                'path' => $d,
            ]);

            $rawFiles = Storage::disk('ftp_buildsight')->files($scanPath);

            $files = collect($rawFiles)
                ->filter(fn($f) => preg_match('/\.(jpg|jpeg|png|webp)$/i', $f))
                ->map(fn($f) => [
                    'type' => 'image',
                    'name' => basename($f),
                    'path' => $f,
                    'url' => route('company.image.serve', ['path' => base64_encode($f)]),
                    'size' => $this->formatBytes(Storage::disk('ftp_buildsight')->size($f)),
                    'timestamp' => $this->extractTimestamp(basename($f)),
                    'modified' => Storage::disk('ftp_buildsight')->lastModified($f),
                ])
                ->sortBy('timestamp')
                ->values();

            return response()->json([
                'path' => $scanPath,
                'full_path' => $scanPath,
                'folders' => $dirs->values(),
                'images' => $files->values(),
                'total' => $dirs->count() + $files->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('BuildSight FTP browse failed', [
                'project_id' => $projectId,
                'scan_path' => $scanPath,
                'ftp_host' => $setting->ip,
                'ftp_root' => $setting->path,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Could not read FTP path',
                'path' => $scanPath,
                'full_path' => $scanPath,
                'detail' => $e->getMessage(),
            ], 500);
        }
    }



    // public function apiTimelapse(Request $request)
    // {
    //     dd($request->all());

    //     $setting = $this->bootFtpDisk();
    //     if (!$setting) {
    //         Log::error('BuildSight apiTimelapse: FTP not configured');
    //         return response()->json(['frames'

    //         => [], 'total' => 0, 'error' => 'FTP not configured'], 500);
    //     }

    //     $projectId = $request->input('project_id');
    //     $project = Project::find($projectId);
    //     if (!$project) {
    //         Log::warning('BuildSight apiTimelapse: project not found', ['project_id' => $projectId]);
    //         return response()->json(['frames' => [], 'total' => 0, 'error' => 'Project not found'], 404);
    //     }

    //     $dateFrom = $request->input('date_from', $request->input('date', Carbon::today()->toDateString()));
    //     $dateTo = $request->input('date_to', $dateFrom);
    //     $maxFrames = (int) $request->input('max_frames', 120);

    //     // Build set of allowed date prefixes: "20260420", "20260421", …
    //     $allowedPrefixes = [];
    //     $cursor = Carbon::parse($dateFrom);
    //     $end = Carbon::parse($dateTo);
    //     while ($cursor->lte($end)) {
    //         $allowedPrefixes[] = $cursor->format('Ymd'); // "20260420"
    //         $cursor->addDay();
    //     }

    //     // Scan path is just the project folder (flat)
    //     $scanPath = rtrim($setting->path, '/') . '/' . ltrim($project->ftp_folder, '/');

    //     Log::info('BuildSight apiTimelapse: start', [
    //         'project_id' => $projectId,
    //         'ftp_folder' => $project->ftp_folder,
    //         'scan_path' => $scanPath,
    //         'date_from' => $dateFrom,
    //         'date_to' => $dateTo,
    //         'max_frames' => $maxFrames,
    //         'allowed_prefixes' => $allowedPrefixes,
    //     ]);

    //     try {
    //         Log::debug('BuildSight apiTimelapse: listing files', ['scan_path' => $scanPath]);

    //         $allFiles = Storage::disk('ftp_buildsight')->files($scanPath);

    //         Log::info('BuildSight apiTimelapse: folder listed', [
    //             'scan_path' => $scanPath,
    //             'total_files' => count($allFiles),
    //         ]);

    //         $collected = [];

    //         foreach ($allFiles as $f) {
    //             $basename = basename($f);

    //             // Must be an image
    //             if (!preg_match('/\.(jpg|jpeg|png|webp)$/i', $basename))
    //                 continue;

    //             // Filename must start with one of the allowed date prefixes
    //             // e.g. "20260420120704361-schedule.jpg" starts with "20260420"
    //             $filePrefix = substr($basename, 0, 8);
    //             if (!in_array($filePrefix, $allowedPrefixes))
    //                 continue;

    //             $timestamp = $this->extractTimestamp($basename);

    //             Log::debug('BuildSight apiTimelapse: matched file', [
    //                 'file' => $basename,
    //                 'prefix' => $filePrefix,
    //                 'timestamp' => $timestamp,
    //             ]);

    //             $collected[] = [
    //                 'path' => $f,
    //                 'filename' => $basename,
    //                 'url' => route('company.image.serve', ['path' => base64_encode($f)]),
    //                 'timestamp' => $timestamp,
    //                 'date' => substr($basename, 0, 4) . '-' . substr($basename, 4, 2) . '-' . substr($basename, 6, 2),
    //             ];
    //         }

    //         Log::info('BuildSight apiTimelapse: files matched after date filter', [
    //             'matched' => count($collected),
    //             'out_of' => count($allFiles),
    //         ]);

    //         // Sort by timestamp ascending
    //         $all = collect($collected)->sortBy('timestamp')->values()->toArray();
    //         $sourceTotal = count($all);

    //         // Uniform sub-sample down to maxFrames
    //         if ($sourceTotal > $maxFrames) {
    //             $step = $sourceTotal / $maxFrames;
    //             $frames = [];
    //             for ($i = 0; $i < $maxFrames; $i++) {
    //                 $frames[] = $all[(int) round($i * $step)];
    //             }
    //             $all = $frames;

    //             Log::info('BuildSight apiTimelapse: sub-sampled', [
    //                 'source_total' => $sourceTotal,
    //                 'after_sample' => count($all),
    //                 'step' => round($step, 2),
    //             ]);
    //         } else {
    //             Log::info('BuildSight apiTimelapse: no sub-sampling needed', [
    //                 'total' => $sourceTotal,
    //             ]);
    //         }

    //         Log::info('BuildSight apiTimelapse: done', [
    //             'frames_returned' => count($all),
    //             'source_total' => $sourceTotal,
    //         ]);

    //         return response()->json([
    //             'frames' => $all,
    //             'total' => count($all),
    //             'source_total' => $sourceTotal,
    //         ]);

    //     } catch (\Exception $e) {
    //         Log::error('BuildSight apiTimelapse: fatal error', [
    //             'project_id' => $projectId,
    //             'scan_path' => $scanPath,
    //             'error' => $e->getMessage(),
    //             'exception' => get_class($e),
    //             'file' => $e->getFile(),
    //             'line' => $e->getLine(),
    //             'trace' => $e->getTraceAsString(),
    //         ]);

    //         return response()->json(['frames' => [], 'total' => 0, 'error' => $e->getMessage()], 500);
    //     }
    // }


    public function apiTimelapse(Request $request)
    {
        $setting = $this->bootFtpDisk();
        if (!$setting) {
            Log::error('BuildSight apiTimelapse: FTP not configured');
            return response()->json(['frames' => [], 'total' => 0, 'error' => 'FTP not configured'], 500);
        }

        $projectId = $request->input('project_id');
        $project = Project::find($projectId);
        if (!$project) {
            Log::warning('BuildSight apiTimelapse: project not found', ['project_id' => $projectId]);
            return response()->json(['frames' => [], 'total' => 0, 'error' => 'Project not found'], 404);
        }

        $dateFrom = $request->input('date_from', $request->input('date', Carbon::today()->toDateString()));
        $dateTo = $request->input('date_to', $dateFrom);
        $timeFrom = $request->input('time_from', '00:00');   // HH:MM
        $timeTo = $request->input('time_to', '23:59');   // HH:MM
        $maxFrames = (int) $request->input('max_frames', 120);
        $quality = (float) $request->input('quality', 0.8); // 0.1 – 1.0 (used as frame density multiplier)
        $quality = max(0.1, min(1.0, $quality));            // clamp to valid range

        // Convert time strings to seconds-since-midnight for easy comparison
        $secFrom = $this->timeToSeconds($timeFrom);  // e.g. "08:30" → 30600
        $secTo = $this->timeToSeconds($timeTo);    // e.g. "17:00" → 61200

        // Build set of allowed date prefixes: ["20260420", "20260421", …]
        $allowedPrefixes = [];
        $cursor = Carbon::parse($dateFrom);
        $end = Carbon::parse($dateTo);
        while ($cursor->lte($end)) {
            $allowedPrefixes[] = $cursor->format('Ymd');
            $cursor->addDay();
        }

        $scanPath = rtrim($setting->path, '/') . '/' . ltrim($project->ftp_folder, '/');

        Log::info('BuildSight apiTimelapse: start', [
            'project_id' => $projectId,
            'ftp_folder' => $project->ftp_folder,
            'scan_path' => $scanPath,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'time_from' => $timeFrom,
            'time_to' => $timeTo,
            'max_frames' => $maxFrames,
            'quality' => $quality,
            'allowed_prefixes' => $allowedPrefixes,
        ]);

        try {
            $allFiles = Storage::disk('ftp_buildsight')->files($scanPath);

            Log::info('BuildSight apiTimelapse: folder listed', [
                'scan_path' => $scanPath,
                'total_files' => count($allFiles),
            ]);

            $collected = [];

            foreach ($allFiles as $f) {
                $basename = basename($f);

                // Must be an image
                if (!preg_match('/\.(jpg|jpeg|png|webp)$/i', $basename))
                    continue;

                // Must match one of the allowed date prefixes (first 8 chars = YYYYMMDD)
                $filePrefix = substr($basename, 0, 8);
                if (!in_array($filePrefix, $allowedPrefixes))
                    continue;

                $timestamp = $this->extractTimestamp($basename);

                // ── Time-of-day filter ────────────────────────────────────────
                // Derive time from timestamp if parseable, else from filename chars
                if ($timestamp) {
                    $dt = Carbon::createFromTimestamp($timestamp);
                    $fileSec = $dt->hour * 3600 + $dt->minute * 60 + $dt->second;
                } else {
                    // Fallback: try to read HHMMSS from filename (chars 8–13)
                    // e.g. "20260420 143501 361-schedule.jpg"
                    $timePart = substr($basename, 8, 6); // "143501"
                    $fileSec = strlen($timePart) === 6
                        ? ((int) substr($timePart, 0, 2)) * 3600 + ((int) substr($timePart, 2, 2)) * 60 + (int) substr($timePart, 4, 2)
                        : -1;
                }

                // Skip if outside the requested time window
                if ($fileSec !== -1 && ($fileSec < $secFrom || $fileSec > $secTo))
                    continue;
                // ─────────────────────────────────────────────────────────────

                Log::debug('BuildSight apiTimelapse: matched file', [
                    'file' => $basename,
                    'prefix' => $filePrefix,
                    'timestamp' => $timestamp,
                    'file_sec' => $fileSec,
                ]);

                $collected[] = [
                    'path' => $f,
                    'filename' => $basename,
                    'url' => route('company.image.serve', ['path' => base64_encode($f)]),
                    'timestamp' => $timestamp,
                    'date' => substr($basename, 0, 4) . '-' . substr($basename, 4, 2) . '-' . substr($basename, 6, 2),
                    'time' => $timestamp ? Carbon::createFromTimestamp($timestamp)->format('H:i:s') : null,
                ];
            }

            Log::info('BuildSight apiTimelapse: files matched after date+time filter', [
                'matched' => count($collected),
                'out_of' => count($allFiles),
            ]);

            // Sort ascending by timestamp
            $all = collect($collected)->sortBy('timestamp')->values()->toArray();
            $sourceTotal = count($all);

            // ── Quality-aware sub-sampling ────────────────────────────────────
            // quality=1.0 → use maxFrames exactly
            // quality=0.5 → use maxFrames * 0.5 (fewer frames, faster playback load)
            // quality=0.1 → very sparse — good for quick preview
            $targetFrames = (int) ceil($maxFrames * $quality);
            $targetFrames = max(1, $targetFrames);

            if ($sourceTotal > $targetFrames) {
                $step = $sourceTotal / $targetFrames;
                $frames = [];
                for ($i = 0; $i < $targetFrames; $i++) {
                    $frames[] = $all[(int) round($i * $step)];
                }
                $all = $frames;

                Log::info('BuildSight apiTimelapse: sub-sampled', [
                    'source_total' => $sourceTotal,
                    'target_frames' => $targetFrames,
                    'after_sample' => count($all),
                    'quality' => $quality,
                    'step' => round($step, 2),
                ]);
            } else {
                Log::info('BuildSight apiTimelapse: no sub-sampling needed', ['total' => $sourceTotal]);
            }

            Log::info('BuildSight apiTimelapse: done', [
                'frames_returned' => count($all),
                'source_total' => $sourceTotal,
            ]);

            return response()->json([
                'frames' => $all,
                'total' => count($all),
                'source_total' => $sourceTotal,
                'quality' => $quality,
                'time_from' => $timeFrom,
                'time_to' => $timeTo,
            ]);

        } catch (\Exception $e) {
            Log::error('BuildSight apiTimelapse: fatal error', [
                'project_id' => $projectId,
                'scan_path' => $scanPath,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['frames' => [], 'total' => 0, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Convert "HH:MM" or "HH:MM:SS" to seconds since midnight.
     */
    protected function timeToSeconds(string $time): int
    {
        $parts = explode(':', $time);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $s = (int) ($parts[2] ?? 0);
        return $h * 3600 + $m * 60 + $s;
    }
    public function apiTimelapseUpload(Request $request)
    {
        $request->validate([
            'project_id' => 'required|integer',
            'date_from' => 'required|date',
            'date_to' => 'required|date',
            'frame_delay' => 'required|integer|min:20|max:5000',
            'frames' => 'required|array|min:1|max:500',
            'frames.*.path' => 'required|string',
        ]);

        $ffmpegBin = env('FFMPEG_PATH', 'ffmpeg');
        if (!file_exists($ffmpegBin)) {
            return response()->json(['error' => 'FFmpeg not found — set FFMPEG_PATH in .env'], 500);
        }

        $setting = $this->bootFtpDisk();
        if (!$setting) {
            return response()->json(['error' => 'FTP not configured'], 500);
        }

        $frameDelay = (int) $request->input('frame_delay');
        $frames = $request->input('frames');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tl_' . uniqid();
        $frameDir = $tmpDir . DIRECTORY_SEPARATOR . 'frames';
        mkdir($frameDir, 0755, true);

        try {
            // ── Step 1: fetch frames from FTP ────────────────────────────────────
            $fps = max(1, round(1000 / $frameDelay, 2));
            $frameCount = 0;

            foreach ($frames as $i => $frame) {
                try {
                    $contents = Storage::disk('ftp_buildsight')->get($frame['path']);
                    $dest = $frameDir . DIRECTORY_SEPARATOR . str_pad($frameCount, 5, '0', STR_PAD_LEFT) . '.jpg';
                    file_put_contents($dest, $contents);
                    $frameCount++;
                } catch (\Exception $e) {
                    Log::warning('BuildSight timelapse: skipping frame', ['index' => $i, 'error' => $e->getMessage()]);
                }
            }

            if ($frameCount === 0) {
                throw new \Exception('No frames could be fetched from FTP');
            }

            // ── Step 2: run FFmpeg ───────────────────────────────────────────────
            $outputFile = $tmpDir . DIRECTORY_SEPARATOR . 'timelapse.mp4';

            $cmd = sprintf(
                '"%s" -y -framerate %s -i "%s" -vf "scale=trunc(iw/2)*2:trunc(ih/2)*2" -c:v libx264 -crf 23 -pix_fmt yuv420p -preset fast -movflags +faststart "%s"',
                $ffmpegBin,
                $fps,
                $frameDir . DIRECTORY_SEPARATOR . '%05d.jpg',
                $outputFile
            );

            exec($cmd . ' 2>&1', $lines, $code);

            if ($code !== 0 || !file_exists($outputFile) || filesize($outputFile) < 1000) {
                throw new \Exception('FFmpeg failed (exit ' . $code . '): ' . implode("\n", array_slice($lines, -5)));
            }

            // ── Step 3: stream MP4 to browser ────────────────────────────────────
            $filename = 'timelapse_' . $dateFrom . '_' . $dateTo . '.mp4';

            // Clean up frames before streaming (MP4 is already built)
            array_map('unlink', glob($frameDir . DIRECTORY_SEPARATOR . '*.jpg') ?: []);
            @rmdir($frameDir);

            return response()->download($outputFile, $filename, [
                'Content-Type' => 'video/mp4',
                'Cache-Control' => 'no-store',
            ])->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            // Cleanup on failure
            array_map('unlink', glob($frameDir . DIRECTORY_SEPARATOR . '*.jpg') ?: []);
            @rmdir($frameDir);
            @unlink($tmpDir . DIRECTORY_SEPARATOR . 'timelapse.mp4');
            @rmdir($tmpDir);

            Log::error('BuildSight timelapse: failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function apiComparison(Request $request)
    {
        $setting = $this->bootFtpDisk();
        // dd($request->all());
        if (!$setting) {
            return response()->json(['error' => 'FTP not configured'], 500);
        }

        $projectId = $request->input('project_id');
        $project = Project::find($projectId);

        if (!$project) {
            Log::warning('BuildSight apiComparison: project not found', ['project_id' => $projectId]);
            return response()->json(['error' => 'Project not found'], 404);
        }

        $dateA = $request->input('date_a', Carbon::yesterday()->toDateString());
        $dateB = $request->input('date_b', Carbon::today()->toDateString());

        $fetchDay = function (string $date) use ($project, $setting): array {
            // Files are flat in the project folder — date is in the filename (20260420...)
            $base = rtrim($setting->path, '/') . '/' . ltrim($project->ftp_folder, '/');

            // Convert date to the prefix used in filenames e.g. "2026-04-20" → "20260420"
            $datePrefix = str_replace('-', '', $date); // "20260420"

            Log::debug('BuildSight apiComparison fetchDay', [
                'project_id' => $project->id,
                'date' => $date,
                'date_prefix' => $datePrefix,
                'base' => $base,
            ]);

            try {
                return collect(Storage::disk('ftp_buildsight')->files($base))
                    ->filter(fn($f) => preg_match('/\.(jpg|jpeg|png|webp)$/i', $f))
                    ->filter(fn($f) => str_starts_with(basename($f), $datePrefix)) // only this date
                    ->map(fn($f) => [
                        'filename' => basename($f),
                        'url' => route('company.image.serve', ['path' => base64_encode($f)]),
                        'timestamp' => $this->extractTimestamp(basename($f)),
                    ])
                    ->sortBy('timestamp')->values()->toArray();

            } catch (\Exception $e) {
                Log::error('BuildSight apiComparison fetchDay failed', [
                    'project_id' => $project->id,
                    'date' => $date,
                    'base' => $base,
                    'ftp_host' => $setting->ip,
                    'error' => $e->getMessage(),
                    'exception' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ]);
                return [];
            }
        };

        $allA = $fetchDay($dateA);
        $allB = $fetchDay($dateB);

        $pickNoon = function (array $imgs, string $date): ?array {
            if (!$imgs)
                return null;
            $noon = Carbon::parse($date)->setTime(12, 0)->timestamp;
            return collect($imgs)->sortBy(fn($i) => abs(($i['timestamp'] ?? 0) - $noon))->first();
        };

        return response()->json([
            'all_a' => $allA,
            'all_b' => $allB,
            'a' => $pickNoon($allA, $dateA),
            'b' => $pickNoon($allB, $dateB),
        ]);
    }

    public function serveImage(Request $request)
    {
        $setting = $this->bootFtpDisk();

        if (!$setting) {
            abort(500, 'FTP not configured');
        }

        $path = base64_decode($request->query('path', ''));

        if (!$path) {
            Log::warning('BuildSight serveImage: empty path');
            abort(404);
        }

        if (str_contains($path, '..')) {
            Log::warning('BuildSight serveImage: path traversal attempt', ['path' => $path]);
            abort(403);
        }

        try {
            $contents = Storage::disk('ftp_buildsight')->get($path);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => 'application/octet-stream',
            };

            return response($contents, 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=3600',
            ]);

        } catch (\Exception $e) {
            Log::error('BuildSight FTP serveImage failed', [
                'path' => $path,
                'full_path' => rtrim($setting->path, '/') . '/' . $path,
                'ftp_host' => $setting->ip,
                'ftp_root' => $setting->path,
                'error' => $e->getMessage(),
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            abort(404);
        }
    }

    public function serveTimelapse(Request $request)
    {
        $path = base64_decode($request->input('path'));

        $setting = $this->bootFtpDisk();
        if (!$setting) {
            abort(500, 'FTP not configured');
        }

        try {
            $contents = Storage::disk('ftp_buildsight')->get($path);
        } catch (\Exception $e) {
            abort(404, 'File not found');
        }

        return response($contents, 200, [
            'Content-Type' => 'video/mp4',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
            'Content-Length' => strlen($contents),
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    protected function extractTimestamp(string $filename): int
    {
        // Format: YYYYMMDDHHMMSSmmm-label.jpg  (14 digits then optional millis)
        if (preg_match('/^(\d{14})/', $filename, $m)) {
            try {
                return Carbon::createFromFormat('YmdHis', $m[1])->timestamp;
            } catch (\Exception $e) {
                Log::warning('BuildSight extractTimestamp failed', [
                    'filename' => $filename,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        // Fallback: original YYYYMMDD_HHMMSS pattern
        if (preg_match('/(\d{8})_(\d{6})/', $filename, $m)) {
            try {
                return Carbon::createFromFormat('Ymd_His', $m[1] . '_' . $m[2])->timestamp;
            } catch (\Exception $e) {
                Log::warning('BuildSight extractTimestamp failed', [
                    'filename' => $filename,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        // Fallback: bare unix timestamp
        if (preg_match('/(\d{10})/', $filename, $m)) {
            return (int) $m[1];
        }
        return 0;
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024)
            return $bytes . ' B';
        if ($bytes < 1048576)
            return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 2) . ' MB';
    }
}