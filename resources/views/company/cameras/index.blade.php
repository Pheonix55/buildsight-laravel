@extends('layouts.app')

@section('title', 'Cameras')

@section('content')

{{-- HEADER --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">

    <div>
        <h2 class="text-2xl font-bold text-slate-900">All Cameras</h2>
        <p class="text-sm text-slate-500 mt-1">Manage and monitor all project cameras</p>
    </div>

    <a href="{{ route('company.cameras.create') }}"
       class="flex items-center gap-2 bg-gradient-to-r from-indigo-600 to-blue-600 text-white
              text-sm font-semibold px-5 py-2.5 rounded-xl shadow-md
              hover:shadow-lg hover:scale-[1.02] transition">

        <span class="material-symbols-outlined text-[18px]">add_circle</span>
        Add Camera
    </a>

</div>

{{-- CARD --}}
<div class="bg-white rounded-2xl shadow-md border border-slate-100 overflow-hidden">

    {{-- TABLE HEADER --}}
    <div class="grid grid-cols-6 bg-slate-50 text-[11px] font-bold text-slate-500
                px-6 py-4 uppercase tracking-wider">

        <div>ID</div>
        <div>Name</div>
        <div>Project</div>
        <div>IP Address</div>
        <div>Status</div>
        <div class="text-right">Actions</div>

    </div>

    {{-- TABLE BODY --}}
    @forelse($cameras as $camera)

        @php
            $isActive = $camera->is_active;
        @endphp

        <div class="grid grid-cols-6 items-center px-6 py-4 border-t border-slate-100
                    hover:bg-slate-50 transition">

            {{-- ID --}}
            <div class="text-sm font-medium text-slate-500">
                #{{ $camera->id }}
            </div>

            {{-- NAME --}}
            <div class="text-sm font-semibold text-slate-800">
                {{ $camera->name }}
            </div>

            {{-- PROJECT --}}
            <div class="text-sm text-slate-500">
                {{ $camera->project_name ?? '—' }}
            </div>

            {{-- IP --}}
            <div class="text-sm text-slate-500 font-mono">
                {{ $camera->ip_address ?? '—' }}
            </div>

            {{-- STATUS --}}
            <div>
                @if($isActive)
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px]
                                 font-semibold bg-emerald-50 text-emerald-600 border border-emerald-100">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px]
                                 font-semibold bg-red-50 text-red-600 border border-red-100">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        Inactive
                    </span>
                @endif
            </div>

            {{-- ACTIONS --}}
            <div class="flex justify-end gap-2">

                {{-- VIEW --}}
                <a href="{{ route('company.cameras.show', $camera->id) }}"
                   class="p-2 rounded-lg hover:bg-indigo-50 text-slate-500 hover:text-indigo-600 transition"
                   title="View">
                    <span class="material-symbols-outlined text-[18px]">visibility</span>
                </a>

                {{-- EDIT --}}
                <a href="{{ route('company.cameras.edit', $camera->id) }}"
                   class="p-2 rounded-lg hover:bg-amber-50 text-slate-500 hover:text-amber-600 transition"
                   title="Edit">
                    <span class="material-symbols-outlined text-[18px]">edit</span>
                </a>

                {{-- DELETE --}}
                <form action="{{ route('company.cameras.destroy', $camera->id) }}"
                      method="POST"
                      onsubmit="return confirm('Are you sure you want to delete this camera?')">

                    @csrf
                    @method('DELETE')

                    <button type="submit"
                        class="p-2 rounded-lg hover:bg-red-50 text-slate-500 hover:text-red-600 transition"
                        title="Delete">

                        <span class="material-symbols-outlined text-[18px]">delete</span>
                    </button>

                </form>

            </div>

        </div>

    @empty

        <div class="p-14 text-center">
            <div class="text-slate-400 text-sm">No cameras found</div>
        </div>

    @endforelse

</div>

@endsection