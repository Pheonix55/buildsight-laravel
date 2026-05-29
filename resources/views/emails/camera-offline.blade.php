@component('mail::message')
    # Camera Offline Alert

    A camera in your project has gone offline.

    | Field | Value |
    |----------|-------|
    | Project | {{ $project->name }} |
    | Camera | {{ $camera->name }} |
    | IP | {{ $camera->ip_address }} |
    | Location | {{ $camera->location ?? 'N/A' }} |
    | Since | {{ now()->format('Y-m-d H:i:s') }} UTC |

    @component('mail::button', ['url' => config('app.url') . '/projects/' . $project->id, 'color' => 'red'])
        View Project Dashboard
    @endcomponent

    Thanks,<br>
    {{ config('app.name') }}
@endcomponent
