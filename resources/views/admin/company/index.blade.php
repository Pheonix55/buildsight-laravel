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
    <section class="grid grid-cols-1 gap-4">

        <!-- All Companies Table -->
        <div
            class="bg-surface-white rounded-2xl shadow-sm border border-secondary-container/60 xl:col-span-3 overflow-hidden">
            <div class="px-5 py-4 border-b border-secondary-container flex justify-between items-center">
                <div>
                    <h3 class="font-bold text-[15px] text-on-surface">All Companies</h3>
                </div>
               <a href="{{ route('admin.company.create') }}">
    <button
        class="text-primary text-[15px] font-semibold hover:underline transition-all flex items-center gap-1">
        Create Company 
        <span class="material-symbols-outlined" style="font-size:14px">arrow_forward</span>
    </button>
</a>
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
                    </tbody>
                </table>
            </div>
        </div>

    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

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
                columns: [
                    { data: 'profile',  orderable: false },
                    { data: 'email' },
                    { data: 'phone',    orderable: false },
                    { data: 'status' },
                    { data: 'actions',  orderable: false },
                ],
            });

        });
    </script>
@endsection