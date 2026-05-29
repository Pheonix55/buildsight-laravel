<?php

// ─── app/Models/Agent.php ─────────────────────────────────────────────────────
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use App\Models\Company;
use App\Models\Project;
use App\Models\Camera;
class Agent extends Model
{
    protected $fillable = [
        'company_id',
        'project_id',
        'agent_id',
        'name',
        'token',
        'active',
        'version',
        'last_seen_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'active' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
    public function cameras()
    {
        return $this->hasMany(Camera::class);
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at
            && $this->last_seen_at->greaterThanOrEqualTo(now()->subMinutes(2));
    }
}