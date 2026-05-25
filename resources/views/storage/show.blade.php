@extends('layouts.app')

@section('content')

<div class="max-w-3xl mx-auto bg-white dark:bg-gray-900 rounded-2xl shadow p-6">

    <h2 class="text-2xl font-bold mb-6 text-gray-800 dark:text-white">
        Storage Detail
    </h2>

    <div class="space-y-3 text-sm">

        <div>
            <span class="font-semibold">ID:</span>
            {{ $data->id }}
        </div>

        <div>
            <span class="font-semibold">IP:</span>
            {{ $data->ip }}
        </div>

        <div>
            <span class="font-semibold">Server:</span>
            {{ $data->server }}
        </div>

        <div>
            <span class="font-semibold">Username:</span>
            {{ $data->username }}
        </div>

        <div>
            <span class="font-semibold">Password:</span>
            {{ $data->password }}
        </div>

        <div>
            <span class="font-semibold">Path:</span>
            {{ $data->path }}
        </div>

    </div>

    <div class="mt-6">
        <a href="{{ route('admin.storage.index') }}"
           class="px-4 py-2 bg-gray-700 text-white rounded-lg">
            Back
        </a>
    </div>

</div>

@endsection