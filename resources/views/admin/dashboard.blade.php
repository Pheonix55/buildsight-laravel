@extends('layouts.app')
@section('content')
    <!-- Page Title -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-900">
                Good morning, {{ auth()->user()->name }} 👋
            </h2>
            <p class="text-sm text-text-muted mt-0.5">Here's what's happening at {{ config('app.name') }} today.</p>
        </div>

        <div
            class="flex items-center gap-2 text-sm text-text-muted bg-surface-white border border-secondary-container rounded-xl px-4 py-2 w-fit">
            <span class="material-symbols-outlined text-primary" style="font-size:16px">calendar_today</span>
            <span id="current-date" class="font-medium text-on-surface"></span>
        </div>
    </div>

    <!-- ── METRIC CARDS ── -->
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-3 lg:gap-4">

        <!-- Card 1 -->
        <div
            class="bg-surface-white p-4 rounded-2xl shadow-sm border border-secondary-container/60 flex flex-col gap-3 hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div class="p-2 bg-primary/10 rounded-xl text-primary">
                    <span class="material-symbols-outlined" style="font-size:18px">event_available</span>
                </div>
                <span class="text-status-completed text-[11px] font-bold flex items-center gap-0.5">
                    <span class="material-symbols-outlined" style="font-size:14px">trending_up</span> 5%
                </span>
            </div>
            <div>
                <p class="text-text-muted text-[11px] font-medium uppercase tracking-wide">
                    Total Companies
                </p>

                <h4 class="text-3xl font-bold text-on-surface mt-0.5">
                    {{ $totalCompanies }}
                </h4>
            </div>
        </div>

        <!-- Card 4 -->
        <div
            class="bg-surface-white p-4 rounded-2xl shadow-sm border border-secondary-container/60 flex flex-col gap-3 hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div class="p-2 bg-status-upcoming/10 rounded-xl text-status-upcoming">
                    <span class="material-symbols-outlined" style="font-size:18px">schedule</span>
                </div>
            </div>
            <div>
                <p class="text-text-muted text-[11px] font-medium uppercase tracking-wide">
                    Total Projects
                </p>

                <h4 class="text-3xl font-bold text-on-surface mt-0.5">
                    {{ $totalProjects }}
                </h4>
            </div>
        </div>

        <!-- Card 5 -->
        <div
            class="bg-surface-white p-4 rounded-2xl shadow-sm border border-secondary-container/60 flex flex-col gap-3 hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div class="p-2 bg-primary/10 rounded-xl text-primary">
                    <span class="material-symbols-outlined" style="font-size:18px">done_all</span>
                </div>
            </div>
            <div>
                <p class="text-text-muted text-[11px] font-medium uppercase tracking-wide">
                    Total Cameras
                </p>

                <h4 class="text-3xl font-bold text-on-surface mt-0.5">
                    {{ $totalCameras }}
                </h4>
            </div>
        </div>

    </section>

    <!-- ── CHARTS ROW ── -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">

    </section>

    <!-- ── TABLES ROW ── -->
    <section class="grid grid-cols-1  gap-4">

        <!-- Today's Appointments Table -->
        <div
            class="bg-surface-white rounded-2xl shadow-sm border border-secondary-container/60 xl:col-span-3 overflow-hidden">
            <div class="px-5 py-4 border-b border-secondary-container flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-[15px] text-on-surface">All Companies</h3>
                    {{-- <p class="text-[11px] text-text-muted mt-0.5">4 scheduled · 1 cancelled</p> --}}
                </div>
                <button
                    class="text-primary text-[12px] font-semibold hover:underline transition-all flex items-center gap-1">
                    View All <span class="material-symbols-outlined" style="font-size:14px">arrow_forward</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left min-w-[520px]" id="company_table">
                    <thead>

                        <tr class="bg-surface-container-low">
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                profile</th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                Email</th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                Phone</th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                Status</th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-container/70">
                        <!-- Row 1 -->
                        {{-- @foreach ($companies as $company)
                            <tr class="hover:bg-surface-container-low/60 transition-colors">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img alt="Emma Thompson"
                                            class="w-8 h-8 rounded-full object-cover shrink-0 ring-1 ring-secondary-container"
                                            src="{{ asset('storage/' . $company->logo) }}">
                                        <span class="font-semibold text-[13px] text-on-surface">{{ $company->name }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-[13px] text-on-surface-variant">{{ $company->email }}</td>
                                <td class="px-5 py-3.5 text-[13px] text-on-surface-variant">{{ $company->phone }}</td>
                                <td class="px-5 py-3.5 text-[13px] text-on-surface-variant">{{ $company->status }}</td>


                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2">

                                        <!-- VIEW -->
                                        <a href="{{ route('admin.company.show', $company->id) }}"
                                            class="p-2 rounded-lg hover:bg-primary/10 text-text-muted hover:text-primary transition">

                                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                                        </a>

                                        <!-- EDIT -->
                                        <a href="{{ route('admin.company.edit', $company->id) }}"
                                            class="p-2 rounded-lg hover:bg-status-upcoming/10 text-text-muted hover:text-status-upcoming transition">

                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </a>

                                        <!-- DELETE -->
                                        <form action="{{ route('admin.company.destroy', $company->id) }}" method="POST"
                                            onsubmit="return confirm('Are you sure?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                class="p-2 rounded-lg hover:bg-red-100 text-text-muted hover:text-red-600 transition">

                                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                            </button>

                                        </form>

                                    </div>
                                </td>
                            </tr>
                        @endforeach --}}

                    </tbody>
                </table>
            </div>
        </div>



    </section>

    <section class="grid grid-cols-1  gap-4">

        <!-- Projects Table -->
        <div
            class="bg-surface-white rounded-2xl shadow-sm border border-secondary-container/60 xl:col-span-3 overflow-hidden">

            <div class="px-5 py-4 border-b border-secondary-container flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-[15px] text-on-surface">All Projects</h3>
                    <p class="text-[11px] text-text-muted mt-0.5">Project list</p>
                </div>

                <button
                    class="text-primary text-[12px] font-semibold hover:underline transition-all flex items-center gap-1">
                    View All <span class="material-symbols-outlined" style="font-size:14px">arrow_forward</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left min-w-[520px]" id="projects_table">

                    <thead>
                        <tr class="bg-surface-container-low">
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                Name
                            </th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                Project Code
                            </th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                Start Date
                            </th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                End Date
                            </th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">
                                Status
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-secondary-container/70">

                        {{-- @forelse ($projects as $project)
                            <tr class="hover:bg-surface-container-low/60 transition-colors">

                                <!-- Name -->
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">

                                        <span class="font-semibold text-[13px] text-on-surface">
                                            {{ $project->name }}
                                        </span>

                                    </div>
                                </td>

                                <!-- Project Code -->
                                <td class="px-5 py-3.5 text-[13px] text-on-surface-variant">
                                    {{ $project->project_code }}
                                </td>

                                <!-- Start Date -->
                                <td class="px-5 py-3.5 text-[13px] text-on-surface-variant">
                                    {{ $project->start_date->format('d-m-Y') }}
                                </td>

                                <!-- End Date -->
                                <td class="px-5 py-3.5 text-[13px] text-on-surface-variant">
                                    {{ $project->end_date->format('d-m-Y') }}
                                </td>

                                <!-- Status -->
                                <td class="px-5 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold
                                    {{ $project->status == 'completed' ? 'bg-status-completed/10 text-status-completed' : 'bg-status-upcoming/10 text-status-upcoming' }}">

                                        <span class="w-1.5 h-1.5 rounded-full"></span>

                                        {{ ucfirst($project->status) }}
                                    </span>
                                </td>

                            </tr>

                        @empty --}}
                        {{-- <tr>
                            <td colspan="5" class="text-center py-6 text-text-muted">
                                No projects found
                            </td>
                        </tr> --}}
                        {{-- @endforelse --}}

                    </tbody>

                </table>
            </div>
        </div>





    </section>
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // Tell jQuery to send CSRF token with every ajax request
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });

            initDataTable('#company_table', {
                ajax: {
                    url: '{{ route('datatable.company') }}',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        Accept: 'application/json'
                    }
                },
                serverSide: true,
                columns: [{
                        data: 'profile',
                        orderable: false
                    },
                    {
                        data: 'email'
                    },
                    {
                        data: 'phone',
                        orderable: false
                    },
                    {
                        data: 'status'
                    },

                    {
                        data: 'actions',
                        orderable: false
                    },
                ],
            });

            initDataTable('#projects_table', {
                ajax: {
                    url: '{{ route('datatable.project') }}',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        Accept: 'application/json'
                    }

                },
                serverSide: true,
                columns: [{
                        data: 'project_info',
                        orderable: false
                    },
                    {
                        data: 'code',
                        orderable: false
                    },
                    {
                        data: 'start',
                        orderable: false
                    }, // start date
                    {
                        data: 'end',
                        orderable: false
                    }, // end date — or split them
                    {
                        data: 'status_badge',
                        orderable: false
                    },
                ],
            });
        });
    </script>
@endsection
