<?php
namespace App\Models;
use App\Models\Camera;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;

class CameraStatus extends Model
{
    public $timestamps = false;

    protected $fillable = ['camera_id', 'project_id', 'status', 'latency_ms', 'checked_at'];
    protected $casts = ['checked_at' => 'datetime'];

    public function camera()
    {
        return $this->belongsTo(Camera::class);
    }
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
