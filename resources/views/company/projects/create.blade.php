@extends('layouts.app')
@section('title', 'Create Project')

@section('content')

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <div class="flex items-center gap-2 text-sm text-text-muted mb-1">
                <a href="#" class="hover:text-primary transition-colors">Projects</a>

                <span class="material-symbols-outlined" style="font-size:14px">
                    chevron_right
                </span>

                <span class="text-on-surface font-medium">
                    New Project
                </span>
            </div>

            <h2 class="text-xl font-bold text-on-surface">
                Create New Project
            </h2>

            <p class="text-sm text-text-muted mt-0.5">
                Fill in the details below to create a new project.
            </p>
        </div>

        <a href="#"
            class="flex items-center gap-2 text-sm text-slate-500 hover:text-[#536c77] bg-white border border-slate-200 px-4 py-2 rounded-xl transition-all hover:shadow-sm w-fit">

            <span class="material-symbols-outlined" style="font-size:16px">
                arrow_back
            </span>

            Back to Projects
        </a>
    </div>

    <form action="{{ route('company.projects.store') }}" method="POST" id="create-project-form">
        @csrf

        {{-- SUCCESS MESSAGE --}}
        @if (session('success'))
            <div
                class="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm shadow-sm">
                <span class="material-symbols-outlined text-green-500" style="font-size:18px">check_circle</span>
                {{ session('success') }}
            </div>
        @endif

        {{-- ERROR MESSAGE --}}
        @if (session('error'))
            <div
                class="mb-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm shadow-sm">
                <span class="material-symbols-outlined text-red-500" style="font-size:18px">error</span>
                {{ session('error') }}
            </div>
        @endif

        {{-- VALIDATION ERRORS --}}
        @if ($errors->any())
            <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm shadow-sm">
                <div class="flex items-center gap-2 mb-2">
                    <span class="material-symbols-outlined text-red-500" style="font-size:18px">warning</span>
                    <span class="font-semibold">Please fix the following errors:</span>
                </div>
                <ul class="list-disc ml-6 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <input type="hidden" name="created_by" value="{{ auth()->id() }}">

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

            {{-- ── LEFT COLUMN ── --}}
            <div class="xl:col-span-2 space-y-5">

                {{-- BASIC INFORMATION --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-primary/10 rounded-xl">
                            <span class="material-symbols-outlined text-primary" style="font-size:18px">work</span>
                        </div>
                        <div>
                            <h3 class="font-bold text-[14px] text-on-surface">Basic Information</h3>
                            <p class="text-[11px] text-text-muted">Project core details</p>
                        </div>
                    </div>
                    <div class="p-6 space-y-5">

                        {{-- PROJECT NAME --}}
                        <div>
                            <label class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">
                                Project Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}"
                                placeholder="Enter project name" required
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                            @error('name')
                                <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- PROJECT CODE --}}
                        <div>
                            <label class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">
                                Project Code
                            </label>
                            <input type="text" name="project_code" value="{{ old('project_code') }}"
                                placeholder="PRJ-001"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                            @error('project_code')
                                <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- DESCRIPTION --}}
                        <div>
                            <label class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">
                                Description
                            </label>
                            <textarea name="description" rows="3" placeholder="Project description..."
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all resize-none">{{ old('description') }}</textarea>
                            @error('description')
                                <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                {{-- LOCATION --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-blue-50 rounded-xl">
                            <span class="material-symbols-outlined text-blue-500" style="font-size:18px">location_on</span>
                        </div>
                        <div>
                            <h3 class="font-bold text-[14px] text-on-surface">Location Information</h3>
                            <p class="text-[11px] text-text-muted">Project location details</p>
                        </div>
                    </div>
                    <div class="p-6 space-y-5">

                        {{-- LAT LNG --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">Latitude</label>
                                <input type="number" name="lat" value="{{ old('lat') }}" placeholder="Latitude"
                                    step="any"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                            </div>
                            <div>
                                <label
                                    class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">Longitude</label>
                                <input type="number" name="lng" value="{{ old('lng') }}" placeholder="Longitude"
                                    step="any"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                            </div>
                        </div>

                        {{-- ADDRESS 1 --}}
                        <div>
                            <label class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">Address
                                Line 1</label>
                            <input type="text" name="address_1" value="{{ old('address_1') }}"
                                placeholder="Street address"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                        </div>

                        {{-- ADDRESS 2 --}}
                        <div>
                            <label class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">
                                Address Line 2
                                <span class="normal-case font-normal text-slate-400 ml-1">(optional)</span>
                            </label>
                            <input type="text" name="address_2" value="{{ old('address_2') }}"
                                placeholder="Apartment, suite, floor..."
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                        </div>

                        {{-- COUNTRY + CITY --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">Country</label>
                                <select name="country_id" id="country-dropdown"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all">
                                    <option value="">Select Country</option>
                                    @foreach ($countries as $country)
                                        <option value="{{ $country->id }}"
                                            {{ old('country_id') == $country->id ? 'selected' : '' }}>
                                            {{ $country->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('country_id')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label
                                    class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">City</label>
                                <select name="city_id" id="city-dropdown"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-all">
                                    <option value="">Select City</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city->id }}"
                                            {{ old('city_id') == $city->id ? 'selected' : '' }}>
                                            {{ $city->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('city_id')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                    </div>
                </div>

                {{-- DATES / ALERTS / FTP --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">

                    {{-- Project Dates --}}
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-purple-50 rounded-xl">
                            <span class="material-symbols-outlined text-purple-500"
                                style="font-size:18px">calendar_month</span>
                        </div>
                        <div>
                            <h3 class="font-bold text-[14px] text-on-surface">Project Dates & Settings</h3>
                            <p class="text-[11px] text-text-muted">Timeline, alerts and FTP configuration</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-5">

                        {{-- START + END DATE --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">Start
                                    Date</label>
                                <input type="date" name="start_date" value="{{ old('start_date') }}"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                                @error('start_date')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label
                                    class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">End
                                    Date</label>
                                <input type="date" name="end_date" value="{{ old('end_date') }}"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                                @error('end_date')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- ALERTS EMAIL + NOTIFY AFTER --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">Alerts
                                    Email</label>
                                <div class="relative">
                                    <span
                                        class="absolute left-3.5 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400"
                                        style="font-size:16px">mail</span>
                                    <input type="email" name="alerts_email" value="{{ old('alerts_email') }}"
                                        placeholder="alerts@example.com"
                                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                                </div>
                                @error('alerts_email')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label
                                    class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">Send
                                    Alert After (mins)</label>
                                <div class="relative">
                                    <span
                                        class="absolute left-3.5 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400"
                                        style="font-size:16px">timer</span>
                                    <input type="number" name="notify_after" value="{{ old('notify_after') }}"
                                        placeholder="10" min="1"
                                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                                </div>
                                @error('notify_after')
                                    <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- FTP FOLDER --}}
                        <div>
                            <label class="block text-[12px] font-bold text-slate-600 uppercase tracking-wide mb-1.5">FTP
                                Folder</label>
                            <div class="relative">
                                <span
                                    class="absolute left-3.5 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400"
                                    style="font-size:16px">folder</span>
                                <input type="text" name="ftp_folder" value="{{ old('ftp_folder') }}"
                                    placeholder="/project-folder/"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-[13.5px] text-on-surface placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary focus:bg-white transition-all">
                            </div>
                            @error('ftp_folder')
                                <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

            </div>{{-- ── END LEFT COLUMN ── --}}

            {{-- ── RIGHT COLUMN ── --}}
            <div class="xl:col-span-1 space-y-5">

                {{-- PRIORITY --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-orange-50 rounded-xl">
                            <span class="material-symbols-outlined text-orange-500" style="font-size:18px">flag</span>
                        </div>
                        <div>
                            <h3 class="font-bold text-[14px] text-on-surface">Priority</h3>
                            <p class="text-[11px] text-text-muted">Set project urgency level</p>
                        </div>
                    </div>
                    <div class="p-6 space-y-2">
                        @foreach ([
            'low' => ['Low', 'bg-secondary/10 text-secondary', 'bg-secondary'],
            'medium' => ['Medium', 'bg-status-upcoming/10 text-status-upcoming', 'bg-status-upcoming'],
            'high' => ['High', 'bg-status-pending/10 text-status-pending', 'bg-status-pending'],
            'urgent' => ['Urgent', 'bg-status-cancelled/10 text-status-cancelled', 'bg-status-cancelled'],
        ] as $val => [$label, $badge, $dot])
                            <label
                                class="flex items-center gap-3 p-2.5 rounded-xl border-2 cursor-pointer transition-all
                            {{ old('priority', 'medium') == $val ? 'border-primary bg-primary/5' : 'border-slate-200 hover:border-slate-300' }}">
                                <input type="radio" name="priority" value="{{ $val }}"
                                    {{ old('priority', 'medium') == $val ? 'checked' : '' }}
                                    class="accent-primary w-4 h-4">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badge }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- STATUS --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="p-2 bg-green-50 rounded-xl">
                            <span class="material-symbols-outlined text-green-500" style="font-size:18px">toggle_on</span>
                        </div>
                        <div>
                            <h3 class="font-bold text-[14px] text-on-surface">Status</h3>
                            <p class="text-[11px] text-text-muted">Current project state</p>
                        </div>
                    </div>
                    <div class="p-6 space-y-2">
                        @foreach ([
            'active' => ['Active', 'bg-status-completed/10 text-status-completed', 'bg-status-completed'],
            'planning' => ['Planning', 'bg-status-upcoming/10 text-status-upcoming', 'bg-status-upcoming'],
            'on_hold' => ['On Hold', 'bg-status-pending/10 text-status-pending', 'bg-status-pending'],
            'completed' => ['Completed', 'bg-primary/10 text-primary', 'bg-primary'],
            'cancelled' => ['Cancelled', 'bg-status-cancelled/10 text-status-cancelled', 'bg-status-cancelled'],
        ] as $val => [$label, $badge, $dot])
                            <label
                                class="flex items-center gap-3 p-2.5 rounded-xl border-2 cursor-pointer transition-all
                            {{ old('status', 'active') == $val ? 'border-primary bg-primary/5' : 'border-slate-200 hover:border-slate-300' }}">
                                <input type="radio" name="status" value="{{ $val }}"
                                    {{ old('status', 'active') == $val ? 'checked' : '' }} class="accent-primary w-4 h-4">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badge }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- SUBMIT --}}
                <div class="space-y-3">
                    <button type="submit"
                        class="w-full flex items-center justify-center gap-2 py-3 px-6 rounded-xl bg-[#536c77] hover:bg-[#3a4f58] text-white font-bold text-[13.5px] transition-all duration-200 active:scale-[0.98] shadow-sm hover:shadow-md">
                        <span class="material-symbols-outlined" style="font-size:18px">add</span>
                        Create Project
                    </button>
                    <a href="{{ route('company.projects.index') }}"
                        class="w-full flex items-center justify-center gap-2 py-3 px-6 rounded-xl border border-slate-200 text-slate-600 font-semibold text-[13px] hover:bg-slate-50 transition-all duration-200 active:scale-[0.98]">
                        <span class="material-symbols-outlined" style="font-size:16px">cancel</span>
                        Cancel
                    </a>
                </div>

            </div>{{-- ── END RIGHT COLUMN ── --}}

        </div>{{-- ── END GRID ── --}}

    </form>


    {{-- ── STYLES ── --}}
    <style>
        .multiselect-wrapper {
            position: relative;
        }

        .ms-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #536c7718;
            color: #3a4f58;
            border: 1px solid #536c7730;
            border-radius: 8px;
            padding: 2px 8px 2px 8px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            animation: tagIn 0.15s ease;
        }

        @keyframes tagIn {
            from {
                opacity: 0;
                transform: scale(0.85);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .ms-tag button {
            background: none;
            border: none;
            cursor: pointer;
            color: #536c77;
            display: flex;
            align-items: center;
            padding: 0;
            margin-left: 2px;
            border-radius: 50%;
            transition: color 0.15s;
        }

        .ms-tag button:hover {
            color: #c0392b;
        }

        .ms-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 14px;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.1s;
        }

        .ms-option:hover {
            background: #536c7710;
        }

        .ms-option.selected {
            background: #536c7708;
        }

        .ms-option .ms-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            flex-shrink: 0;
        }

        .ms-option .ms-initials {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #536c7720;
            color: #536c77;
            font-size: 11px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .ms-check {
            margin-left: auto;
            color: #536c77;
            opacity: 0;
            transition: opacity 0.15s;
            font-size: 16px !important;
        }

        .ms-option.selected .ms-check {
            opacity: 1;
        }
    </style>
    <script>
        document.getElementById('country-dropdown').addEventListener('change', function() {
            const countryId = this.value;
            const cityDropdown = document.getElementById('city-dropdown');

            // Reset city dropdown
            cityDropdown.innerHTML = '<option value="">Select City</option>';

            if (!countryId) return;

            fetch(`/api/cities/${countryId}`)
                .then(res => res.json())
                .then(cities => {
                    cities.forEach(city => {
                        const option = document.createElement('option');
                        option.value = city.id;
                        option.textContent = city.name;
                        cityDropdown.appendChild(option);
                    });

                    // Re-select old value if validation failed
                    const oldCityId = "{{ old('city_id') }}";
                    if (oldCityId) cityDropdown.value = oldCityId;
                })
                .catch(err => console.error('Failed to load cities:', err));
        });

        // On page load: if a country is already selected (old input), trigger the change
        document.addEventListener('DOMContentLoaded', function() {
            const countryDropdown = document.getElementById('country-dropdown');
            if (countryDropdown.value) {
                countryDropdown.dispatchEvent(new Event('change'));
            }
        });
    </script>
    {{-- <script>
        // ── Logo preview ──
        function previewLogo(e) {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = ev => {
                const img = document.getElementById('logo-preview');
                img.src = ev.target.result;
                img.classList.remove('hidden');
                document.getElementById('logo-placeholder').classList.add('hidden');
                document.getElementById('logo-filename').textContent = file.name;
            };
            reader.readAsDataURL(file);
        }

        // ── Status radio styling ──
        function updateStatusStyle() {
            const active = document.querySelector('input[name="status"][value="active"]').checked;
            const lActive = document.getElementById('status-active-label');
            const lInactive = document.getElementById('status-inactive-label');
            if (active) {
                lActive.classList.add('border-primary', 'bg-primary/5');
                lActive.classList.remove('border-slate-200');
                lInactive.classList.remove('border-slate-400', 'bg-slate-50');
                lInactive.classList.add('border-slate-200');
            } else {
                lInactive.classList.add('border-slate-400', 'bg-slate-50');
                lInactive.classList.remove('border-slate-200');
                lActive.classList.remove('border-primary', 'bg-primary/5');
                lActive.classList.add('border-slate-200');
            }
        }

        // ══════════════════════════════════════════
        //  MULTI-SELECT ENGINE
        // ══════════════════════════════════════════

        // ── Seed data — replace with server-rendered JSON ──


        const MULTISELECT_DATA = {
            users: @json($usersJson),
            managers: @json($managersJson),
        };
        const msState = {
            users: new Set(),
            managers: new Set()
        };

        function initials(name) {
            return name.split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase();
        }

        function renderOptions(key, query = '') {
            const list = document.getElementById(`${key}-options-list`);
            const empty = document.getElementById(`${key}-empty`);
            const items = MULTISELECT_DATA[key].filter(u =>
                u.name.toLowerCase().includes(query.toLowerCase()) ||
                u.email.toLowerCase().includes(query.toLowerCase())
            );
            list.innerHTML = '';
            if (items.length === 0) {
                empty.classList.remove('hidden');
                return;
            }
            empty.classList.add('hidden');
            items.forEach(u => {
                const div = document.createElement('div');
                div.className = 'ms-option' + (msState[key].has(u.id) ? ' selected' : '');
                div.dataset.id = u.id;
                div.innerHTML = `
                ${u.avatar
                    ? `<img src="${u.avatar}" class="ms-avatar" alt="${u.name}" />`
                    : `<div class="ms-initials">${initials(u.name)}</div>`
                }
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-on-surface text-[12.5px] truncate">${u.name}</p>
                    <p class="text-[11px] text-text-muted truncate">${u.email}</p>
                </div>
                <span class="material-symbols-outlined ms-check">check</span>
            `;
                div.addEventListener('click', () => toggleOption(key, u));
                list.appendChild(div);
            });
        }

        function toggleOption(key, user) {
            if (msState[key].has(user.id)) {
                msState[key].delete(user.id);
            } else {
                msState[key].add(user.id);
            }
            renderTags(key);
            renderOptions(key, document.getElementById(`${key}-search`).value);
            renderHiddenInputs(key);
        }

        function renderTags(key) {
            const container = document.getElementById(`${key}-tags`);
            container.innerHTML = '';
            msState[key].forEach(id => {
                const user = MULTISELECT_DATA[key].find(u => u.id === id);
                if (!user) return;
                const tag = document.createElement('span');
                tag.className = 'ms-tag';
                tag.innerHTML = `
                ${initials(user.name)}
                <span class="ml-1">${user.name.split(' ')[0]}</span>
                <button type="button" onclick="removeTag('${key}', ${id})" title="Remove">
                    <span class="material-symbols-outlined" style="font-size:14px">close</span>
                </button>
            `;
                container.appendChild(tag);
            });
        }

        function removeTag(key, id) {
            msState[key].delete(id);
            renderTags(key);
            renderOptions(key, document.getElementById(`${key}-search`).value);
            renderHiddenInputs(key);
        }

        function renderHiddenInputs(key) {
            const container = document.getElementById(`${key}-hidden-inputs`);
            container.innerHTML = '';
            msState[key].forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `${key}[]`;
                input.value = id;
                container.appendChild(input);
            });
        }

        function openDropdown(key) {
            const dd = document.getElementById(`${key}-dropdown`);
            dd.classList.remove('hidden');
            renderOptions(key, document.getElementById(`${key}-search`).value);
        }

        function filterOptions(key) {
            const query = document.getElementById(`${key}-search`).value;
            renderOptions(key, query);
            openDropdown(key);
        }

        function focusSearch(key) {
            document.getElementById(`${key}-search`).focus();
        }

        // Close dropdowns when clicking outside
        document.addEventListener('click', e => {
            ['users', 'managers'].forEach(key => {
                const wrapper = document.getElementById(`${key}-wrapper`);
                const dd = document.getElementById(`${key}-dropdown`);
                if (!wrapper.contains(e.target)) {
                    dd.classList.add('hidden');
                    document.getElementById(`${key}-search`).value = '';
                }
            });
        });

        // Keyboard: Escape closes, Backspace removes last tag
        ['users', 'managers'].forEach(key => {
            document.getElementById(`${key}-search`).addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    document.getElementById(`${key}-dropdown`).classList.add('hidden');
                }
                if (e.key === 'Backspace' && e.target.value === '' && msState[key].size > 0) {
                    const lastId = [...msState[key]].pop();
                    removeTag(key, lastId);
                }
            });
        });

        // Init
        ['users', 'managers'].forEach(key => renderOptions(key));
    </script> --}}

@endsection
