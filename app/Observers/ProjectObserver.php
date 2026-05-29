<?php

namespace App\Observers;

use App\Models\Agent;
use App\Models\Project;
use Illuminate\Support\Str;

class ProjectObserver
{
    /**
     * Tenant creates a project → auto-generate project_code + agent record.
     * The agent record is ready. Tenant just needs to give the project_code
     * to whoever installs the agent on site.
     */
    public function created(Project $project): void
    {
        // Generate a short readable project code if not already set
        if (!$project->project_code) {
            $project->update([
                'project_code' => 'PROJ-' . strtoupper(Str::random(6)),
            ]);
        }

        Agent::create([
            'company_id' => $project->company_id,
            'project_id' => $project->id,
            'agent_id' => 'proj_' . $project->id . '_' . Str::slug($project->name),
            'name' => $project->name,
            'token' => bin2hex(random_bytes(32)),
            'active' => true,
        ]);
    }

    /**
     * Tenant deletes a project → deactivate the agent.
     * Cameras are cascade-deleted by the DB foreign key already.
     * We deactivate (not delete) the agent so its token stops working immediately.
     */
    public function deleted(Project $project): void
    {
        Agent::where('project_id', $project->id)
            ->update(['active' => false]);
    }

    /**
     * Project status changed to cancelled/on_hold → optionally pause agent.
     */
    public function updated(Project $project): void
    {
        if ($project->isDirty('status')) {
            $inactive = in_array($project->status, ['cancelled', 'completed']);

            Agent::where('project_id', $project->id)
                ->update(['active' => !$inactive]);
        }
    }
}