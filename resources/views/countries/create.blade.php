@extends('layouts.app')

@section('title', 'Create Country')

@section('content')

<div class="max-w-xl mx-auto">

    <div class="flex items-center justify-between mb-5">
        <h2 class="text-xl font-bold text-on-surface">Create Country</h2>

        <a href="{{ route('company.countries.index') }}" class="text-sm text-primary hover:underline">
            ← Back
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border p-6">

        <form method="POST" action="{{ route('company.countries.store') }}" class="space-y-4">
            @csrf

            {{-- 🔴 ERROR MESSAGE BOX --}}
            @if ($errors->any())
                <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- NAME --}}
            <div>
                <label class="text-xs font-bold text-text-muted uppercase">
                    Country Name
                </label>

                <input type="text" name="name"
                       value="{{ old('name') }}"
                       class="w-full mt-1 px-3 py-2 border rounded-xl"
                       placeholder="Pakistan">

                {{-- field error --}}
                @error('name')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            {{-- CODE --}}
            <div>
                <label class="text-xs font-bold text-text-muted uppercase">
                    Country Code
                </label>

                <input type="text" name="code"
                       value="{{ old('code') }}"
                       class="w-full mt-1 px-3 py-2 border rounded-xl"
                       placeholder="PK">

                @error('code')
                    <span class="text-red-500 text-sm">{{ $message }}</span>
                @enderror
            </div>

            {{-- BUTTON --}}
            <button class="w-full bg-primary text-white py-2.5 rounded-xl font-bold">
                Save Country
            </button>

        </form>

    </div>
</div>

@endsection