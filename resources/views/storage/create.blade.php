@extends('layouts.app')

@section('title', 'Add Storage')

@section('content')

    <div class="max-w-xl mx-auto">

        {{-- HEADER --}}
        <div class="flex items-center justify-between mb-5">

            <div>
                <h2 class="text-xl font-bold text-on-surface">Add Storage</h2>
                <p class="text-sm text-text-muted">Create new storage record</p>
            </div>

            <a href="/admin/storage" class="text-sm text-primary hover:underline">
                ← Back
            </a>

        </div>

        {{-- CARD --}}
        <div class="bg-white border border-secondary-container/60 rounded-2xl shadow-sm p-6">

            <form action="/admin/storage/store" method="POST" class="space-y-5">
                @if ($errors->any())
                    <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">

                        <div class="font-bold mb-2">
                            Please fix the following errors:
                        </div>

                        <ul class="list-disc ml-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>

                    </div>
                @endif
                @csrf

                {{-- IP --}}
                <div>
                    <label class="text-xs font-bold text-text-muted uppercase">IP Address</label>
                    @error('ip')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                    <input type="text" name="ip" value="{{ old('ip', $storage->ip ?? '') }}" required
                        class="w-full mt-1 px-4 py-2.5 rounded-xl border border-secondary-container/60">
                </div>

                {{-- SERVER --}}
                <div>
                    <label class="text-xs font-bold text-text-muted uppercase">Server</label>
                    @error('server_name')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                    <input type="text" name="server_name" value="{{ old('server', $storage->server ?? '') }}" required
                        class="w-full mt-1 px-4 py-2.5 rounded-xl border border-secondary-container/60">
                </div>

                {{-- USERNAME --}}
                <div>
                    <label class="text-xs font-bold text-text-muted uppercase">Username</label>
                    @error('username')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                    <input type="text" name="username" value="{{ old('username', $storage->username ?? '') }}" required
                        class="w-full mt-1 px-4 py-2.5 rounded-xl border border-secondary-container/60">
                </div>

                {{-- PASSWORD --}}
                <div>
                    <label class="text-xs font-bold text-text-muted uppercase">Password</label>
                    @error('password')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                    <input type="text" name="password" value="{{ old('password', $storage->password ?? '') }}" required
                        class="w-full mt-1 px-4 py-2.5 rounded-xl border border-secondary-container/60">
                </div>

                {{-- PATH --}}
                <div>
                    <label class="text-xs font-bold text-text-muted uppercase">Path</label>
                    @error('path')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                    <input type="text" name="path" value="{{ old('path', $storage->path ?? '') }}" required
                        class="w-full mt-1 px-4 py-2.5 rounded-xl border border-secondary-container/60">
                </div>

                <div class="pt-2 flex justify-center">
                    <button type="submit"
                        class="flex items-center gap-2 py-2.5 px-6 rounded-xl bg-primary text-white font-bold">

                        Save Storage

                    </button>
                </div>

            </form>

        </div>

    </div>

@endsection
