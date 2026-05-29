<?php

namespace App\Mail;

use App\Models\Camera;
use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CameraOfflineAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Camera $camera,
        public Project $project,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🔴 Camera Offline: {$this->camera->name} [{$this->project->name}]",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.camera-offline',
        );
    }
}