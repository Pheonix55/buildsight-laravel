<?php

// ─── php artisan make:migration add_agent_monitoring_tables ──────────────────
// Only adds what's missing. Does NOT touch your existing tables structure
// beyond adding new columns to cameras.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->string('agent_id')->unique();    // e.g. "proj_4_mainoffice"
            // goes into client's config.json
            $table->string('name');                  // e.g. "Main Office Agent"
            $table->string('token', 64)->unique();   // X-Agent-Token header value
            $table->boolean('active')->default(true);
            $table->string('version')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        // ── 2. Add monitoring columns to your existing cameras table ──────────
        Schema::table('cameras', function (Blueprint $table) {
            // Which agent monitors this camera
            $table->foreignId('agent_id')
                ->nullable()
                ->after('project_id')
                ->constrained('agents')
                ->nullOnDelete();

            // How to check this camera
            // rtsp_port | snapshot | ping | rtsp_then_snapshot
            $table->string('check_method')
                ->default('rtsp_port')
                ->after('upload_method');

            // RTSP port (your existing 'port' column is the HTTP port)
            $table->integer('rtsp_port')
                ->default(554)
                ->after('port');

            // Live status reported by the agent
            // online | offline | unknown
            $table->string('status')
                ->default('unknown')
                ->after('is_active');

            // Last measured response time in ms
            $table->integer('latency_ms')
                ->default(0)
                ->after('status');

            // last_seen_at already exists in your cameras table —
            // the agent will update it on every check
        });

        // ── 3. Camera status history (append-only log) ────────────────────────
        Schema::create('camera_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_id')
                ->constrained('cameras')
                ->cascadeOnDelete();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->string('status');           // online | offline
            $table->integer('latency_ms')->default(0);
            $table->timestamp('checked_at');

            // Index for fast history queries per camera
            $table->index(['camera_id', 'checked_at']);
            $table->index(['project_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camera_statuses');

        Schema::table('cameras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agent_id');
            $table->dropColumn(['check_method', 'rtsp_port', 'status', 'latency_ms']);
        });

        Schema::dropIfExists('agents');
    }
};