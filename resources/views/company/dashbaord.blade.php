@extends('layouts.app')
@section('content')
    <!-- Page Title -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-on-surface">Good morning, {{ auth()->user()->name }} 👋</h2>
            <p class="text-sm text-text-muted mt-0.5">Here's what's happening at {{ config('app.name') }} today.</p>
        </div>
        <div
            class="flex items-center gap-2 text-sm text-text-muted bg-surface-white border border-secondary-container rounded-xl px-4 py-2 w-fit">
            <span class="material-symbols-outlined text-primary" style="font-size:16px">calendar_today</span>
            <span id="current-date" class="font-medium text-on-surface"></span>
        </div>
    </div>

    <!-- ── METRIC CARDS ── -->
    <section class="grid grid-cols-1 sm:grid-cols-4 gap-3 lg:gap-4">

        <!-- Card 1 -->

        <!-- Card 2 -->
        {{--   <div
            class="bg-surface-white p-4 rounded-2xl shadow-sm border border-secondary-container/60 flex flex-col gap-3 hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div class="p-2 bg-accent-lavender/50 rounded-xl text-tertiary">
                    <span class="material-symbols-outlined" style="font-size:18px">group</span>
                </div>
                <span class="text-status-completed text-[11px] font-bold flex items-center gap-0.5">
                    <span class="material-symbols-outlined" style="font-size:14px">trending_up</span> 2%
                </span>
            </div>
            <div>
                <p class="text-text-muted text-[11px] font-medium uppercase tracking-wide">Total Patients</p>
                <h4 class="text-3xl font-bold text-on-surface mt-0.5">1,240</h4>
            </div>
        </div> --}}

        <!-- Card 3 -->
        {{--  <div
            class="bg-surface-white p-4 rounded-2xl shadow-sm border border-secondary-container/60 flex flex-col gap-3 hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div class="p-2 bg-status-completed/10 rounded-xl text-status-completed">
                    <span class="material-symbols-outlined" style="font-size:18px">payments</span>
                </div>
                <span class="text-status-completed text-[11px] font-bold flex items-center gap-0.5">
                    <span class="material-symbols-outlined" style="font-size:14px">trending_up</span> 8%
                </span>
            </div>
            <div>
                <p class="text-text-muted text-[11px] font-medium uppercase tracking-wide">Revenue Today</p>
                <h4 class="text-3xl font-bold text-on-surface mt-0.5">$4,250</h4>
            </div>
        </div> --}}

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
                    Cameras Online
                </p>

                <h4 class="text-3xl font-bold text-on-surface mt-0.5">
                    {{ $camerasOnline }}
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
                    Cameras Down
                </p>

                <h4 class="text-3xl font-bold text-on-surface mt-0.5">
                    {{ $camerasOffline }}
                </h4>
            </div>
        </div>

        <!-- Card 6 -->
        {{--  <div
            class="bg-surface-white p-4 rounded-2xl shadow-sm border border-secondary-container/60 flex flex-col gap-3 hover:shadow-md transition-shadow">
            <div class="flex justify-between items-start">
                <div class="p-2 bg-status-pending/10 rounded-xl text-status-pending">
                    <span class="material-symbols-outlined" style="font-size:18px">hourglass_empty</span>
                </div>
            </div>
            <div>
                <p class="text-text-muted text-[11px] font-medium uppercase tracking-wide">Pending Pay.</p>
                <h4 class="text-3xl font-bold text-on-surface mt-0.5">3</h4>
            </div>
        </div> --}}

    </section>


    <!-- ── CHARTS ROW ── -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        <!-- Weekly Bar Chart -->
        @include('partials.trendchart')
        <!-- Donut / Treatment Breakdown -->
        @include('partials.dougnutchart')
    </section>

    <!-- ── TABLES ROW ── -->
    <section class="grid grid-cols-1  gap-4">

        <div
            class="bg-surface-white rounded-2xl shadow-sm border border-secondary-container/60 xl:col-span-3 overflow-hidden">
            <div class="px-5 py-4 border-b border-secondary-container flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-[15px] text-on-surface">All Projects</h3>
                    {{-- <p class="text-[11px] text-text-muted mt-0.5">4 scheduled · 1 cancelled</p> --}}
                </div>
                <button
                    class="text-primary text-[12px] font-semibold hover:underline transition-all flex items-center gap-1">
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left min-w-[520px]" id="projectsTable">
                    <thead>
                        <tr class="bg-surface-container-low">
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">Project
                            </th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">Code</th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">Location
                            </th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">Priority
                            </th>
                            <th class="px-5 py-3 text-[10px] font-bold text-text-muted uppercase tracking-wider">Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-secondary-container/70"></tbody>
                </table>


            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {

                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': "Application/json"
                    }
                });

                initDataTable('#projectsTable', {
                    ajax: {
                        url: '{{ route('datatable.company.project') }}',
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
                            data: 'location',
                            orderable: false
                        },
                        {
                            data: 'status_badge',
                            orderable: false
                        },
                        {
                            data: 'priority_badge',
                            orderable: false
                        },
                        {
                            data: 'actions',
                            orderable: false
                        },
                    ],
                });
            });
        </script>
        <script>
            const chartData = {!! json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
        </script>
    </section>
@endsection
