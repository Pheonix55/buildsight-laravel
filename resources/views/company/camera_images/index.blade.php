@extends('layouts.app')

@section('content')
    <style>
        .view-toggle-btn {
            color: var(--color-text-muted, #6b7280);
        }

        .view-toggle-btn.active-view {
            color: var(--color-primary, #006162);
            background: color-mix(in srgb, var(--color-primary, #006162) 10%, transparent);
        }

        .camera-item.selected {
            background: color-mix(in srgb, var(--color-primary, #006162) 10%, transparent);
            color: var(--color-primary, #006162);
            font-weight: 600;
        }

        .explorer-item {
            transition: background .12s;
        }

        .explorer-item:hover .item-actions {
            opacity: 1;
        }

        .item-actions {
            opacity: 0;
            transition: opacity .15s;
        }

        input[type=range].accent-primary {
            accent-color: #006162;
        }
    </style>
    <div class="flex flex-col gap-4 h-full">

        {{-- ── PAGE HEADER ── --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-on-surface">BuildSight <span class="text-text-muted font-normal">/ CCTV
                        Monitor</span></h2>
                <p class="text-sm text-text-muted mt-0.5">Browse, compare and replay construction camera footage.</p>
            </div>
            <div
                class="flex items-center gap-2 text-sm bg-surface-white border border-secondary-container rounded-xl px-4 py-2 w-fit">
                <span class="material-symbols-outlined text-status-completed"
                    style="font-size:15px">fiber_manual_record</span>
                <span class="text-[11px] font-semibold text-status-completed font-mono">FTP CONNECTED</span>
            </div>
        </div>
        {{-- ── MAIN SHELL ── --}}
        <div class="flex gap-4 min-h-[80vh]">

            {{-- ── LEFT SIDEBAR – Project / Camera tree ── --}}
            <aside class="w-60 shrink-0 flex flex-col gap-2">
                <div
                    class="bg-surface-white border border-secondary-container/60 rounded-2xl overflow-hidden flex flex-col h-full">
                    <div class="px-4 py-3 border-b border-secondary-container flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary" style="font-size:16px">folder_open</span>
                        <span class="text-[12px] font-bold text-on-surface uppercase tracking-wide">Projects</span>
                    </div>

                    <div class="flex-1 overflow-y-auto py-2 " id="project-tree">
                        @forelse($projects as $project)
                            <div class="project-node">
                                {{-- Project row --}}
                                <button
                                    onclick="selectProject({{ $project->id }}, '{{ addslashes($project->name) }}', '{{ $project->ftp_folder }}' )"
                                    class="w-full flex items-center gap-2 px-3 py-2 text-left hover:bg-surface-container-low/60 transition-colors group project-item"
                                    id="proj-btn-{{ $project->id }}">
                                    <span class="material-symbols-outlined text-amber-500"
                                        style="font-size:18px">folder</span>
                                    <span
                                        class="text-[13px] font-semibold text-on-surface truncate flex-1">{{ $project->name }}</span>
                                </button>

                                {{-- Cameras --}}
                                {{-- <div id="proj-cameras-{{ $project->id }}" class="hidden pl-3">
                                    @foreach ($project->cameras as $camera)
                                        <button
                                            onclick="selectCamera({{ $project->id }}, {{ $camera->id }}, '{{ addslashes($camera->name) }}')"
                                            class="camera-item w-full flex items-center gap-2 px-3 py-1.5 text-left hover:bg-primary/5 hover:text-primary transition-colors rounded-lg mx-1 my-0.5"
                                            id="cam-btn-{{ $camera->id }}" data-camera-id="{{ $camera->id }}">
                                            <span
                                                class="material-symbols-outlined text-[15px] text-text-muted">videocam</span>
                                            <span
                                                class="text-[12px] text-on-surface-variant truncate">{{ $camera->name }}</span>
                                        </button>
                                    @endforeach
                                </div> --}}
                            </div>
                        @empty
                            <div
                                class="flex flex-col items-center justify-center gap-2 py-8 text-text-muted px-4 text-center">
                                <span class="material-symbols-outlined text-3xl">folder_off</span>
                                <p class="text-[12px]">No projects found</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Storage info --}}
                    <div class="border-t border-secondary-container px-4 py-3">
                        <p class="text-[10px] text-text-muted font-mono truncate">ftp.alsehan.com</p>
                        <p class="text-[10px] text-text-muted font-mono truncate opacity-60" id="ftp-path-display">No path
                            selected</p>
                    </div>
                </div>
            </aside>

            {{-- ── RIGHT PANEL ── --}}
            <div class="flex-1 flex flex-col gap-3 min-w-0">

                {{-- Toolbar --}}
                <div
                    class="bg-surface-white border border-secondary-container/60 rounded-2xl px-4 py-2.5 flex items-center gap-3 flex-wrap">

                    {{-- Breadcrumb --}}
                    <div class="flex items-center gap-1 text-[12px] flex-1 min-w-0 font-mono" id="breadcrumb">
                        <span class="material-symbols-outlined text-text-muted" style="font-size:15px">home</span>
                        <span class="text-text-muted">/ Select a folder</span>
                    </div>

                    {{-- Date filter --}}
                    <div class="flex items-center gap-2">
                        <label class="text-[11px] text-text-muted uppercase font-semibold tracking-wide">Date</label>
                        <input type="date" id="filter-date" value="{{ date('Y-m-d') }}"
                            class="text-[12px] font-mono bg-surface-container border border-secondary-container rounded-lg px-2 py-1 text-on-surface outline-none focus:border-primary"
                            onchange="refreshBrowser()">
                    </div>

                    {{-- View mode --}}
                    <div class="flex items-center border border-secondary-container rounded-lg overflow-hidden">
                        <button onclick="setView('grid')" id="btn-view-grid"
                            class="view-toggle-btn active-view px-2.5 py-1.5 transition-colors" title="Grid view">
                            <span class="material-symbols-outlined text-[17px]">grid_view</span>
                        </button>
                        <button onclick="setView('list')" id="btn-view-list"
                            class="view-toggle-btn px-2.5 py-1.5 transition-colors" title="List view">
                            <span class="material-symbols-outlined text-[17px]">view_list</span>
                        </button>
                    </div>

                    {{-- Sort --}}
                    <select id="sort-select" onchange="sortFiles()"
                        class="text-[11px] font-mono bg-surface-container border border-secondary-container rounded-lg px-2 py-1.5 text-on-surface outline-none focus:border-primary">
                        <option value="time-asc">Time ↑</option>
                        <option value="time-desc">Time ↓</option>
                        <option value="name-asc">Name A–Z</option>
                    </select>

                    {{-- Action buttons --}}
                    <div class="flex items-center gap-1.5 ml-auto">
                        <button onclick="openTimelapse()" id="btn-timelapse"
                            class="disabled:opacity-40 disabled:cursor-not-allowed flex items-center gap-1.5 text-[12px] font-semibold px-3 py-1.5 rounded-xl border border-secondary-container text-on-surface-variant hover:bg-surface-container transition-colors"
                            disabled>
                            <span class="material-symbols-outlined text-[16px]">play_circle</span> Timelapse
                        </button>
                        <button onclick="openComparison()" id="btn-compare"
                            class="disabled:opacity-40 disabled:cursor-not-allowed flex items-center gap-1.5 text-[12px] font-semibold px-3 py-1.5 rounded-xl border border-secondary-container text-on-surface-variant hover:bg-surface-container transition-colors"
                            disabled>
                            <span class="material-symbols-outlined text-[16px]">compare</span>
                            Compare <span id="btn-compare-badge"
                                class="hidden text-[10px] bg-primary text-white rounded-full px-1.5 py-0.5 ml-1"></span>
                        </button>
                    </div>
                </div>

                {{-- File Explorer Body --}}
                <div
                    class="bg-surface-white border border-secondary-container/60 rounded-2xl flex-1 overflow-hidden flex flex-col">

                    {{-- Status bar --}}
                    <div
                        class="px-4 py-2 border-b border-secondary-container/60 flex items-center gap-4 text-[11px] font-mono text-text-muted bg-surface-container-low/40">
                        <span id="status-count">— items</span>
                        <span id="status-selected" class="hidden text-primary font-semibold"></span>
                        <span class="ml-auto" id="status-path">—</span>
                    </div>

                    {{-- List view header (hidden in grid mode) --}}
                    <div id="list-header"
                        class="hidden px-4 py-2 border-b border-secondary-container grid grid-cols-[auto_1fr_120px_100px_80px] items-center gap-3 text-[10px] font-bold text-text-muted uppercase tracking-wider bg-surface-container-low/60">
                        <div class="w-8"></div>
                        <div>Name</div>
                        <div>Modified</div>
                        <div>Size</div>
                        <div class="text-right">Type</div>
                    </div>

                    {{-- Content area --}}
                    <div id="explorer-content" class="flex-1 overflow-y-auto p-4">
                        {{-- Empty state --}}
                        <div id="state-empty"
                            class="flex flex-col items-center justify-center h-full gap-3 text-text-muted py-20">
                            <span class="material-symbols-outlined text-5xl opacity-30">photo_library</span>
                            <p class="text-[14px] font-semibold">Select a project and camera</p>
                            <p class="text-[12px] opacity-70">Images from your CCTV cameras will appear here</p>
                        </div>

                        <div id="state-loading"
                            class="hidden flex flex-col items-center justify-center h-full gap-3 text-text-muted py-20">
                            <div
                                class="w-8 h-8 border-2 border-secondary-container border-t-primary rounded-full animate-spin">
                            </div>
                            <p class="text-[12px]">Fetching from FTP…</p>
                        </div>

                        {{-- Grid view --}}
                        <div id="grid-container"
                            class="hidden grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-3">
                        </div>

                        {{-- List view --}}
                        <div id="list-container" class="hidden divide-y divide-secondary-container/50">
                        </div>
                    </div>

                    {{-- Bottom status --}}
                    <div
                        class="border-t border-secondary-container px-4 py-2 flex items-center gap-4 text-[11px] font-mono text-text-muted bg-surface-container-low/40">
                        <span id="footer-info">Ready</span>
                        <span class="ml-auto text-[10px]" id="footer-camera">—</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div id="modal-tl-config"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div class="bg-surface-white rounded-2xl shadow-2xl w-full max-w-lg flex flex-col overflow-hidden">

            <div class="flex items-center justify-between px-5 py-4 border-b border-secondary-container">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">play_circle</span>
                    <span class="font-bold text-on-surface">Generate Timelapse</span>
                </div>
                <button onclick="closeModal('modal-tl-config')"
                    class="p-1.5 rounded-lg hover:bg-surface-container text-text-muted">
                    <span class="material-symbols-outlined" style="font-size:20px">close</span>
                </button>
            </div>
            {{-- from --}}
            <div class="p-5 flex flex-col gap-5">

                {{-- Date Range --}}
                <div>
                    <p class="text-[11px] font-bold text-text-muted uppercase tracking-wider mb-2">Date Range</p>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] text-text-muted font-semibold">From</label>
                            <input type="date" id="tl-date-from"
                                class="text-[13px] font-mono bg-surface-container border border-secondary-container rounded-xl px-3 py-2 text-on-surface outline-none focus:border-primary transition-colors">
                            <input type="time" id="tl-time-from" value="00:00"
                                class="text-[13px] font-mono bg-surface-container border border-secondary-container rounded-xl px-3 py-2 text-on-surface outline-none focus:border-primary transition-colors">
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] text-text-muted font-semibold">To</label>
                            <input type="date" id="tl-date-to"
                                class="text-[13px] font-mono bg-surface-container border border-secondary-container rounded-xl px-3 py-2 text-on-surface outline-none focus:border-primary transition-colors">
                            <input type="time" id="tl-time-to" value="23:59"
                                class="text-[13px] font-mono bg-surface-container border border-secondary-container rounded-xl px-3 py-2 text-on-surface outline-none focus:border-primary transition-colors">
                        </div>
                    </div>
                </div>

                {{-- Speed + Output --}}
                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-[11px] text-text-muted font-semibold uppercase tracking-wider">Speed</label>
                        <select id="tl-speed-preset" onchange="setTlSpeed(this.value)"
                            class="text-[13px] font-mono bg-surface-container border border-secondary-container rounded-xl px-3 py-2 text-on-surface outline-none focus:border-primary transition-colors">
                            <option value="slow">🐢 Slow — 3s per frame</option>
                            <option value="medium" selected>▶ Medium — 1s per frame</option>
                            <option value="fast">⚡ Fast — 100ms per frame</option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-[11px] text-text-muted font-semibold uppercase tracking-wider">Quality</label>
                        <select id="tl-quality" onchange="setTlQuality(this.value)"
                            class="text-[13px] font-mono bg-surface-container border border-secondary-container rounded-xl px-3 py-2 text-on-surface outline-none focus:border-primary transition-colors">
                            <option value="0.6">Draft (60%)</option>
                            <option value="0.8" selected>Standard (80%)</option>
                            <option value="0.95">High (95%)</option>
                        </select>
                    </div>
                </div>

                {{-- Hidden inputs consumed by JS --}}
                <input type="hidden" id="tl-max-frames" value="120">
                <input type="hidden" id="tl-frame-delay" value="1000">

                {{-- Summary --}}
                <div class="bg-surface-container rounded-xl px-4 py-2.5 text-[12px] font-mono text-text-muted"
                    id="tl-config-summary">
                    Select dates to see estimate
                </div>

            </div>


            <div class="px-5 pb-5 flex items-center justify-between gap-3">
                <button onclick="closeModal('modal-tl-config')"
                    class="text-[13px] font-semibold px-4 py-2 rounded-xl border border-secondary-container text-on-surface-variant hover:bg-surface-container transition-colors">
                    Cancel
                </button>
                <button onclick="startTimelapse()" id="tl-generate-btn"
                    class="flex items-center gap-2 text-[13px] font-semibold px-5 py-2 rounded-xl bg-primary text-white hover:opacity-90 transition-opacity disabled:opacity-40 disabled:cursor-not-allowed">
                    <span class="material-symbols-outlined text-[18px]">movie</span>
                    Generate Timelapse
                </button>
            </div>
        </div>
    </div>

    <div id="modal-comparison"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div class="bg-surface-white rounded-2xl shadow-2xl w-full max-w-5xl flex flex-col overflow-hidden max-h-[95vh]">

            {{-- Header --}}
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-secondary-container shrink-0">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary" style="font-size:20px">compare</span>
                    <span class="font-bold text-on-surface">Image Comparison</span>
                    <span class="text-[12px] font-mono text-text-muted" id="cmp-modal-meta"></span>
                </div>
                <button onclick="closeModal('modal-comparison')"
                    class="p-1.5 rounded-lg hover:bg-surface-container text-text-muted">
                    <span class="material-symbols-outlined" style="font-size:20px">close</span>
                </button>
            </div>

            {{-- Mode tabs --}}
            <div class="flex gap-1 px-4 pt-3 border-b border-secondary-container pb-0 shrink-0">
                <button onclick="setCmpMode('slider')" id="cmp-tab-slider"
                    class="cmp-tab text-[12px] font-semibold px-4 py-2 rounded-t-lg border-b-2 border-primary text-primary">
                    ⇄ Slider
                </button>
                <button onclick="setCmpMode('split')" id="cmp-tab-split"
                    class="cmp-tab text-[12px] font-semibold px-4 py-2 rounded-t-lg border-b-2 border-transparent text-text-muted hover:text-on-surface transition-colors">
                    ⊟ Split
                </button>
            </div>

            {{-- Slider mode --}}
            <div id="cmp-slider-view" class="relative w-full"
                style="min-height:500px;cursor:col-resize;user-select:none;background:#000;overflow:hidden">
                <img id="cmp-img-b" class="absolute inset-0 w-full h-full object-contain" src="" alt="">
                <img id="cmp-img-a" class="absolute inset-0 w-full h-full object-contain" src="" alt=""
                    style="clip-path:inset(0 50% 0 0)">
                <div id="cmp-divider" class="absolute top-0 bottom-0 w-0.5 bg-primary"
                    style="left:50%;transform:translateX(-50%)"></div>
                <div id="cmp-handle"
                    class="absolute w-9 h-9 rounded-full bg-primary border-2 border-white flex items-center justify-center text-white font-bold text-sm"
                    style="top:50%;left:50%;transform:translate(-50%,-50%);cursor:col-resize">⇄</div>
                <div class="absolute top-3 left-3 bg-black/60 text-primary border border-primary/40 text-[11px] font-mono px-2 py-1 rounded"
                    id="cmp-label-a">DATE A</div>
                <div class="absolute top-3 right-3 bg-black/60 text-primary border border-primary/40 text-[11px] font-mono px-2 py-1 rounded"
                    id="cmp-label-b">DATE B</div>
                <div id="cmp-loading" class="hidden absolute inset-0 bg-black/80 flex items-center justify-center">
                    <div class="w-7 h-7 border-2 border-white/20 border-t-white rounded-full animate-spin"></div>
                </div>
            </div>

            {{-- Split mode --}}
            <div id="cmp-split-view" class="hidden flex-1 grid grid-cols-2 divide-x divide-secondary-container"
                style="min-height:500px">
                <div class="relative bg-black overflow-hidden">
                    <img id="cmp-split-a" class="w-full h-full object-cover" src="" alt="">
                    <div class="absolute top-3 left-3 bg-black/60 text-primary border border-primary/40 text-[11px] font-mono px-2 py-1 rounded"
                        id="cmp-split-label-a">DATE A</div>
                </div>
                <div class="relative bg-black overflow-hidden">
                    <img id="cmp-split-b" class="w-full h-full object-cover" src="" alt="">
                    <div class="absolute top-3 left-3 bg-black/60 text-primary border border-primary/40 text-[11px] font-mono px-2 py-1 rounded"
                        id="cmp-split-label-b">DATE B</div>
                </div>
            </div>

            {{-- Per-day filmstrips --}}
            <div class="grid grid-cols-2 divide-x divide-secondary-container border-t border-secondary-container shrink-0">
                <div>
                    <p class="text-[10px] font-bold text-text-muted uppercase tracking-wider px-3 pt-2 font-mono"
                        id="film-label-a">Date A</p>
                    <div class="flex gap-1 overflow-x-auto px-3 pb-2 pt-1" id="cmp-film-a" style="min-height:52px">
                    </div>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-text-muted uppercase tracking-wider px-3 pt-2 font-mono"
                        id="film-label-b">Date B</p>
                    <div class="flex gap-1 overflow-x-auto px-3 pb-2 pt-1" id="cmp-film-b" style="min-height:52px">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="modal-lightbox" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4"
        onclick="closeModal('modal-lightbox')">
        <div class="relative max-w-5xl w-full max-h-full flex flex-col items-center gap-3"
            onclick="event.stopPropagation()">
            <img id="lightbox-img" class="max-h-[80vh] max-w-full rounded-xl object-contain shadow-2xl" src=""
                alt="">
            <p id="lightbox-label" class="text-white/70 text-[12px] font-mono"></p>
            <div class="flex items-center gap-3">
                <button onclick="lightboxNav(-1)"
                    class="text-white/70 hover:text-white transition-colors p-2 rounded-lg hover:bg-white/10">
                    <span class="material-symbols-outlined">chevron_left</span>
                </button>
                <button onclick="closeModal('modal-lightbox')"
                    class="text-white/70 hover:text-white transition-colors p-2 rounded-lg hover:bg-white/10">
                    <span class="material-symbols-outlined">close</span>
                </button>
                <button onclick="lightboxNav(1)"
                    class="text-white/70 hover:text-white transition-colors p-2 rounded-lg hover:bg-white/10">
                    <span class="material-symbols-outlined">chevron_right</span>
                </button>
            </div>
        </div>
    </div>

    <div id="modal-timelapse"
        class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
        <div class="bg-surface-white rounded-2xl shadow-2xl w-full max-w-5xl flex flex-col overflow-hidden max-h-[95vh]">
            {{-- Header --}}
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-secondary-container shrink-0">
                <div class="flex items-center gap-2"><span class="material-symbols-outlined text-primary"
                        style="font-size:20px">play_circle</span><span
                        class="font-bold text-on-surface">Timelapse</span><span
                        class="text-[12px] font-mono text-text-muted" id="tl-modal-meta"></span></div>
                <div class="flex items-center gap-2"><button onclick="openTlConfig()"
                        class="text-[11px] font-semibold px-3 py-1.5 rounded-lg border border-secondary-container text-on-surface-variant hover:bg-surface-container transition-colors flex items-center gap-1"><span
                            class="material-symbols-outlined text-[15px]">tune</span>Reconfigure </button><button
                        onclick="closeModal('modal-timelapse')"
                        class="p-1.5 rounded-lg hover:bg-surface-container text-text-muted hover:text-on-surface transition-colors"><span
                            class="material-symbols-outlined" style="font-size:20px">close</span></button></div>
            </div>{{-- Progress bar (shown during generation) --}}
            <div id="tl-progress-wrap"
                class="hidden px-5 py-3 border-b border-secondary-container bg-surface-container-low/50 shrink-0">
                <div class="flex items-center justify-between mb-1.5"><span
                        class="text-[11px] font-semibold text-on-surface" id="tl-progress-label">Loading
                        frames…</span><span class="text-[11px] font-mono text-text-muted" id="tl-progress-pct">0%</span>
                </div>
                <div class="h-1.5 bg-secondary-container rounded-full overflow-hidden">
                    <div id="tl-progress-bar" class="h-full bg-primary rounded-full transition-all duration-200"
                        style="width:0%"></div>
                </div>
                <p class="text-[10px] text-text-muted font-mono mt-1" id="tl-progress-sub"></p>
            </div>
            {{-- Canvas --}}

            <div class="relative bg-black flex-1 flex items-center justify-center overflow-hidden"
                style="min-height:360px"><canvas id="tl-canvas" class="max-w-full max-h-full object-contain"
                    width="1280" height="720"></canvas>
                <div class="absolute bottom-0 left-0 right-0 flex items-end justify-between pointer-events-none px-3 pb-3">
                    <span class="text-white text-[11px] font-mono bg-black/60 px-2 py-1 rounded"
                        id="tl-ts">--:--:--</span><span
                        class="text-white/50 text-[11px] font-mono bg-black/60 px-2 py-1 rounded" id="tl-counter">0 /
                        0</span>
                </div>
                <div id="tl-loading-overlay" class="hidden absolute inset-0 flex items-center justify-center bg-black/80">
                    <div class="flex flex-col items-center gap-3 text-white">
                        <div class="w-8 h-8 border-2 border-white/20 border-t-white rounded-full animate-spin"></div>
                        <p class="text-[12px] font-mono" id="tl-loading-msg">Loading frames…</p>
                    </div>
                </div>
            </div>
            {{-- Playback controls --}}
            <div
                class="px-4 py-3 bg-surface-container-low border-t border-secondary-container flex items-center gap-3 shrink-0">
                <button onclick="tlSkip(-10)" class="text-text-muted hover:text-primary transition-colors"
                    title="Back 10"><span class="material-symbols-outlined"
                        style="font-size:20px">replay_10</span></button><button onclick="togglePlay()" id="tl-play-btn"
                    class="w-9 h-9 rounded-full bg-primary flex items-center justify-center text-white hover:opacity-80 transition-opacity shrink-0"><span
                        class="material-symbols-outlined" style="font-size:18px">play_arrow</span></button><button
                    onclick="tlSkip(10)" class="text-text-muted hover:text-primary transition-colors"
                    title="Forward 10"><span class="material-symbols-outlined"
                        style="font-size:20px">forward_10</span></button><input type="range" id="tl-scrubber"
                    min="0" value="0" step="1" oninput="tlSeek(this.value)"
                    class="flex-1 h-1.5 rounded-full appearance-none bg-secondary-container cursor-pointer accent-primary"><select
                    id="tl-speed" onchange="tlChangeSpeed(this.value)"
                    class="text-[11px] font-mono bg-surface-container border border-secondary-container rounded-lg px-2 py-1 text-on-surface outline-none">
                    <option value="400">0.25×</option>
                    <option value="200">0.5×</option>
                    <option value="100" selected>1×</option>
                    <option value="50">2×</option>
                    <option value="25">4×</option>
                    <option value="10">10×</option>
                </select>{{-- Save status badge --}}
                <div id="tl-save-status"
                    class="hidden items-center gap-1.5 text-[11px] font-mono px-3 py-1.5 rounded-lg border">
                    <span class="material-symbols-outlined text-[14px]" id="tl-save-icon">movie</span>
                    <span id="tl-save-text">Generating MP4…</span>
                </div>
                <a id="tl-download-btn" href="#" download=""
                    class="hidden items-center gap-1.5 text-[13px] font-semibold px-4 py-2 rounded-xl bg-primary text-white hover:opacity-90 transition-opacity shrink-0">
                    <span class="material-symbols-outlined text-[16px]">download</span>
                    Download MP4
                </a>
            </div>
            <div class="flex gap-1 overflow-x-auto px-3 pb-3 pt-1 bg-surface-container-low scrollbar-thin"
                id="tl-filmstrip" style="min-height:60px">
            </div>

        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {

            // ═══════════════════════════════════════════════════════════════
            // STATE
            // ═══════════════════════════════════════════════════════════════
            const state = {
                projectId: null,
                projectName: '',
                currentPath: '',
                date: '',
                files: [],
                folders: [],
                allItems: [],
                viewMode: 'grid',
                sortMode: 'time-asc',
                selected: new Set(),
                lightboxIndex: 0,
                tl: {
                    frames: [],
                    index: 0,
                    playing: false,
                    timer: null,
                    speed: 100,
                    loaded: null
                },
                cmp: {
                    mode: 'slider'
                },
            };

            // ═══════════════════════════════════════════════════════════════
            // UTILS
            // ═══════════════════════════════════════════════════════════════
            function fmtTime(ts) {
                return new Date(ts * 1000).toLocaleTimeString();
            }

            function fmtDateTime(ts) {
                return new Date(ts * 1000).toLocaleString([], {
                    dateStyle: 'short',
                    timeStyle: 'short'
                });
            }

            function el(id) {
                return document.getElementById(id);
            }

            // ═══════════════════════════════════════════════════════════════
            // MODAL
            // ═══════════════════════════════════════════════════════════════
            function closeModal(id) {
                el(id).classList.add('hidden');
                if (id === 'modal-timelapse') tlStop();
            }

            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    ['modal-timelapse', 'modal-comparison', 'modal-lightbox', 'modal-tl-config']
                    .forEach(closeModal);
                }
                if (!el('modal-lightbox').classList.contains('hidden')) {
                    if (e.key === 'ArrowLeft') lightboxNav(-1);
                    if (e.key === 'ArrowRight') lightboxNav(1);
                }
            });

            // ═══════════════════════════════════════════════════════════════
            // SIDEBAR & PROJECT
            // ═══════════════════════════════════════════════════════════════
            function selectProject(projectId, projectName, folder) {
                state.projectId = projectId;
                state.projectName = projectName;
                state.folder = folder;
                state.date = el('filter-date').value;
                document.querySelectorAll('.project-item').forEach(b => b.classList.remove('selected'));
                el(`proj-btn-${projectId}`).classList.add('selected');
                el('btn-timelapse').disabled = false;
                el('footer-camera').textContent = `📁 ${projectName}`;
                el('ftp-path-display').textContent = `project/${projectId}`;
                state.selected.clear();
                updateSelectionUI();
                browsePath('');
            }

            function refreshBrowser() {
                state.date = el('filter-date').value;
                if (state.projectId) browsePath(state.currentPath);
            }

            // ═══════════════════════════════════════════════════════════════
            // FTP BROWSER
            // ═══════════════════════════════════════════════════════════════
            async function browsePath(subPath) {
                if (!state.projectId) return;
                state.currentPath = subPath;
                showState('loading');
                try {
                    const params = new URLSearchParams({
                        project_id: state.projectId,
                        path: subPath,
                        date: state.date
                    });
                    const res = await fetch(`{{ route('company.api.browse') }}?${params}`, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.error) {
                        showError(data.error, data.path);
                        return;
                    }

                    if (data.images == 0) {
                        showError('no images to fetch form ftp', data.path);
                        return;
                    }

                    state.folders = data.folders || [];
                    state.files = data.images || [];
                    state.allItems = [...state.files];
                    state.selected.clear();
                    updateSelectionUI();
                    updateBreadcrumb(data.path);
                    el('status-path').textContent = data.path;
                    el('status-count').textContent =
                        `${data.total} items (${state.folders.length} folders, ${state.files.length} images)`;
                    el('footer-info').textContent = `${state.files.length} image(s) · ${state.projectName}`;
                    renderExplorer();
                } catch (e) {
                    showError('Failed to connect to FTP: ' + e.message);
                }
            }

            function renderExplorer() {
                sortItems();
                state.viewMode === 'grid' ? renderGrid() : renderList();
            }

            function sortItems() {
                const s = state.sortMode;
                state.allItems = [...state.files].sort((a, b) => {
                    if (s === 'time-asc') return (a.timestamp || 0) - (b.timestamp || 0);
                    if (s === 'time-desc') return (b.timestamp || 0) - (a.timestamp || 0);
                    return a.name.localeCompare(b.name);
                });
            }

            function renderGrid() {
                showState('grid');
                const c = el('grid-container');
                const folderHtml = state.folders.map(f => `
            <button onclick="browsePath('${f.path}')"
                class="explorer-item flex flex-col items-center gap-2 p-3 rounded-xl border border-secondary-container/60 hover:border-primary/40 hover:bg-primary/5 transition-all text-left group">
                <span class="material-symbols-outlined text-amber-400 text-4xl">folder</span>
                <span class="text-[11px] font-semibold text-on-surface text-center break-all leading-tight line-clamp-2">${f.name}</span>
            </button>`).join('');
                const imgHtml = state.allItems.map((f, i) => `
            <div id="img-card-${i}"
                class="explorer-item relative flex flex-col rounded-xl border-2 ${state.selected.has(i) ? 'border-primary ring-2 ring-primary/30' : 'border-secondary-container/60'} hover:border-primary/40 hover:shadow-md transition-all overflow-hidden group cursor-pointer"
                onclick="openLightbox(${i})">
                <div class="aspect-video bg-surface-container overflow-hidden relative">
                    <img src="${f.url}" alt="${f.name}" loading="lazy"
                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                        onerror="this.parentElement.innerHTML='<div class=\'w-full h-full flex items-center justify-center text-text-muted text-3xl\'>🖼</div>'">
                    <div class="item-actions absolute top-1.5 right-1.5 flex gap-1">
                        <button onclick="event.stopPropagation();toggleSelect(${i})"
                            class="w-6 h-6 rounded-full ${state.selected.has(i) ? 'bg-primary' : 'bg-black/60'} flex items-center justify-center text-white text-[10px] hover:bg-primary transition-colors">
                            <span class="material-symbols-outlined" style="font-size:13px">${state.selected.has(i) ? 'check_circle' : 'radio_button_unchecked'}</span>
                        </button>
                    </div>
                    ${state.selected.has(i) ? `<div class="absolute top-1.5 left-1.5 bg-primary text-white text-[9px] font-bold rounded-full w-5 h-5 flex items-center justify-center">${[...state.selected].indexOf(i) + 1}</div>` : ''}
                </div>
                <div class="px-2 py-1.5 bg-surface-white">
                    <p class="text-[10px] font-mono text-on-surface-variant truncate">${f.name}</p>
                    ${f.timestamp ? `<p class="text-[9px] text-text-muted font-mono">${fmtTime(f.timestamp)}</p>` : ''}
                </div>
            </div>`).join('');
                c.innerHTML = folderHtml + imgHtml;
                if (!state.folders.length && !state.allItems.length) showState('empty');
            }

            function renderList() {
                showState('list');
                const c = el('list-container');
                const folderRows = state.folders.map(f => `
            <div class="explorer-item flex items-center gap-3 px-4 py-2.5 hover:bg-surface-container-low/60 transition-colors cursor-pointer" onclick="browsePath('${f.path}')">
                <span class="material-symbols-outlined text-amber-400 w-8 text-center shrink-0">folder</span>
                <span class="flex-1 text-[13px] font-semibold text-on-surface truncate">${f.name}</span>
                <span class="w-[120px] text-[11px] font-mono text-text-muted">—</span>
                <span class="w-[100px] text-[11px] font-mono text-text-muted">—</span>
                <span class="w-[80px] text-[11px] font-mono text-text-muted text-right">Folder</span>
            </div>`).join('');
                const imgRows = state.allItems.map((f, i) => `
            <div id="img-row-${i}"
                class="explorer-item flex items-center gap-3 px-4 py-2 transition-colors cursor-pointer group ${state.selected.has(i) ? 'bg-primary/5 border-l-2 border-primary' : 'hover:bg-surface-container-low/60'}"
                onclick="openLightbox(${i})">
                <div class="w-8 h-8 rounded overflow-hidden shrink-0 bg-surface-container relative">
                    <img src="${f.url}" class="w-full h-full object-cover" loading="lazy" alt="">
                    ${state.selected.has(i) ? `<div class="absolute inset-0 bg-primary/60 flex items-center justify-center text-white text-[9px] font-bold">${[...state.selected].indexOf(i) + 1}</div>` : ''}
                </div>
                <span class="flex-1 text-[12px] font-mono text-on-surface truncate">${f.name}</span>
                <span class="w-[120px] text-[11px] font-mono text-text-muted">${f.timestamp ? fmtDateTime(f.timestamp) : '—'}</span>
                <span class="w-[100px] text-[11px] font-mono text-text-muted">${f.size || '—'}</span>
                <span class="w-[80px] text-[11px] font-mono text-text-muted text-right">
                    <button onclick="event.stopPropagation();toggleSelect(${i})" class="hover:text-primary ${state.selected.has(i) ? 'text-primary' : ''}">
                        <span class="material-symbols-outlined" style="font-size:16px">${state.selected.has(i) ? 'check_circle' : 'radio_button_unchecked'}</span>
                    </button>
                </span>
            </div>`).join('');
                c.innerHTML = folderRows + imgRows;
                if (!state.folders.length && !state.allItems.length) showState('empty');
            }

            // ─── View / Sort ──────────────────────────────────────────────
            function setView(mode) {
                state.viewMode = mode;
                el('btn-view-grid').classList.toggle('active-view', mode === 'grid');
                el('btn-view-list').classList.toggle('active-view', mode === 'list');
                el('list-header').classList.toggle('hidden', mode !== 'list');
                renderExplorer();
            }

            function sortFiles() {
                state.sortMode = el('sort-select').value;
                renderExplorer();
            }

            // ─── Breadcrumb ───────────────────────────────────────────────
            function updateBreadcrumb(path) {
                const parts = path.split('/').filter(Boolean);
                const bc = el('breadcrumb');
                let html =
                    `<button onclick="browsePath('')" class="hover:text-primary transition-colors text-text-muted"><span class="material-symbols-outlined" style="font-size:15px">home</span></button>`;
                // let built = '';
                // parts.forEach((p, i) => {
                //     built += (i === 0 ? '' : '/') + p;
                //     const snap = built;
                //     html += `<span class="text-text-muted mx-1">/</span>`;
                //     html += i === parts.length - 1 ?
                //         `<span class="text-on-surface font-semibold">${p}</span>` :
                //         `<button onclick="browsePath('${snap}')" class="text-text-muted hover:text-primary transition-colors">${p}</button>`;
                // });
                html += `<span class="text-text-muted mx-1">/${state.folder}</span>`;
                bc.innerHTML = html;
            }

            // ─── Selection ────────────────────────────────────────────────
            function toggleSelect(i) {
                state.selected.has(i) ? state.selected.delete(i) : state.selected.add(i);
                updateSelectionUI();
                renderExplorer();
            }

            function updateSelectionUI() {
                const count = state.selected.size;
                const badge = el('btn-compare-badge');
                const btn = el('btn-compare');
                const status = el('status-selected');
                if (count === 0) {
                    badge.classList.add('hidden');
                    btn.disabled = true;
                    status.classList.add('hidden');
                } else if (count === 2) {
                    badge.textContent = '2';
                    badge.classList.remove('hidden');
                    btn.disabled = false;
                    status.classList.remove('hidden');
                    status.textContent = '2 selected — ready to compare';
                    status.className = 'text-primary font-semibold';
                } else {
                    badge.textContent = count;
                    badge.classList.remove('hidden');
                    btn.disabled = true;
                    status.classList.remove('hidden');
                    status.textContent = count === 1 ?
                        '1 selected — select 1 more to compare' :
                        `${count} selected — select exactly 2 to compare`;
                    status.className = 'text-amber-500 font-semibold';
                }
            }

            // ─── Explorer state helpers ───────────────────────────────────
            function showState(s) {
                ['state-empty', 'state-loading', 'grid-container', 'list-container']
                .forEach(id => el(id).classList.add('hidden'));
                el('list-header').classList.add('hidden');
                if (s === 'empty') {
                    el('state-empty').classList.remove('hidden');
                    return;
                }
                if (s === 'loading') {
                    el('state-loading').classList.remove('hidden');
                    return;
                }
                if (s === 'grid') {
                    el('grid-container').classList.remove('hidden');
                    return;
                }
                if (s === 'list') {
                    el('list-container').classList.remove('hidden');
                    el('list-header').classList.remove('hidden');
                }
            }

            function showError(msg, path = '') {
                showState('empty');
                el('state-empty').innerHTML = `
            <span class="material-symbols-outlined text-5xl opacity-30 text-danger">error</span>
            <p class="text-[14px] font-semibold text-danger">FTP Error</p>
            <p class="text-[12px] font-mono text-text-muted max-w-sm text-center">${msg}</p>
            ${path ? `<p class="text-[11px] font-mono text-text-muted opacity-60">${path}</p>` : ''}`;
            }

            // ─── Lightbox ─────────────────────────────────────────────────
            function openLightbox(index) {
                state.lightboxIndex = index;
                renderLightbox();
                el('modal-lightbox').classList.remove('hidden');
            }

            function renderLightbox() {
                const f = state.allItems[state.lightboxIndex];
                if (!f) return;
                el('lightbox-img').src = f.url;
                el('lightbox-label').textContent =
                    `${f.name}${f.timestamp ? '  ·  ' + fmtDateTime(f.timestamp) : ''}  (${state.lightboxIndex + 1} / ${state.allItems.length})`;
            }

            function lightboxNav(dir) {
                state.lightboxIndex = (state.lightboxIndex + dir + state.allItems.length) % state.allItems.length;
                renderLightbox();
            }

            // ═══════════════════════════════════════════════════════════════
            // TIMELAPSE
            // ═══════════════════════════════════════════════════════════════



            const TL_SPEEDS = {
                slow: {
                    frames: 60,
                    delay: 3000
                },
                medium: {
                    frames: 120,
                    delay: 1000
                },
                fast: {
                    frames: 240,
                    delay: 100
                },
            };

            function setTlSpeed(preset) {
                const s = TL_SPEEDS[preset] || TL_SPEEDS.medium;
                el('tl-max-frames').value = s.frames;
                el('tl-frame-delay').value = s.delay;
                updateTlSummary();
            }

            function setTlQuality(el) {
                const s = TL_SPEEDS[preset] || TL_SPEEDS.medium;
                el('tl-max-frames').value = s.frames;
                el('tl-frame-delay').value = s.delay;
                updateTlSummary();
            }

            function openTlConfig() {
                const today = el('filter-date').value;
                el('tl-date-from').value = today;
                el('tl-date-to').value = today;
                el('tl-time-from').value = '00:00';
                el('tl-time-to').value = '23:59';
                el('tl-speed-preset').value = 'medium';
                setTlSpeed('medium');
                el('modal-tl-config').classList.remove('hidden');
            }

            function updateTlSummary() {
                const from = el('tl-date-from').value;
                const to = el('tl-date-to').value;
                const tFrom = el('tl-time-from').value || '00:00';
                const tTo = el('tl-time-to').value || '23:59';
                const frames = parseInt(el('tl-max-frames').value) || 120;
                const delay = parseInt(el('tl-frame-delay').value) || 1000;
                const quality = el('tl-quality').value || '0.8';
                const summary = el('tl-config-summary');
                if (!from || !to) {
                    summary.textContent = 'Select dates to see estimate';
                    return;
                }
                const days = Math.max(1, Math.round((new Date(to) - new Date(from)) / 86400000) + 1);
                const duration = ((frames * delay) / 1000).toFixed(1);
                summary.textContent = `${from} ${tFrom} → ${to} ${tTo} · ${frames} frames · ~${duration}s playback`;
            }



            const tlCanvas = () => el('tl-canvas');
            const tlCtx = () => tlCanvas().getContext('2d');

            function openTimelapse() {
                if (!state.projectId) return;
                openTlConfig();
            }



            function toggleTlSave() {
                tlSaveToFtp = !tlSaveToFtp;
                el('tl-save-toggle').style.backgroundColor = tlSaveToFtp ? 'var(--color-primary,#006162)' :
                    '#9ca3af';
                el('tl-save-knob').style.transform = tlSaveToFtp ? 'translateX(0)' : 'translateX(-20px)';
                el('tl-save-label').textContent = tlSaveToFtp ? 'Yes' : 'No';
            }
            let tlSaveToFtp = true;


            ['tl-date-from', 'tl-date-to', 'tl-time-from', 'tl-time-to'].forEach(id =>
                el(id)?.addEventListener('input', updateTlSummary));


            async function startTimelapse() {
                const from = el('tl-date-from').value;
                const to = el('tl-date-to').value;
                const maxFrames = parseInt(el('tl-max-frames').value) || 120;
                const delay = parseInt(el('tl-frame-delay').value) || 100;
                const quality = el('tl-quality').value || '0.8';
                if (!from || !to) {
                    alert('Please select a date range.');
                    return;
                }

                closeModal('modal-tl-config');
                el('modal-timelapse').classList.remove('hidden');
                el('tl-modal-meta').textContent =
                    `${state.projectName} · ${from === to ? from : from + ' → ' + to}`;
                tlStop();
                tlResetStatusUI();

                state.tl = {
                    ...state.tl,
                    frames: [],
                    index: 0,
                    playing: false,
                    speed: delay,
                    loaded: null
                };
                setTlProgress(true, 'Fetching frame list from FTP…', 0);

                try {
                    const timeFrom = el('tl-time-from').value || '00:00';
                    const timeTo = el('tl-time-to').value || '23:59';
                    const params = new URLSearchParams({
                        project_id: state.projectId,
                        date_from: from,
                        date_to: to,
                        time_from: timeFrom,
                        time_to: timeTo,
                        max_frames: maxFrames,
                        'quality': quality
                    });
                    const res = await fetch(`{{ route('company.api.timelapse') }}?${params}`, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.error) {
                        tlShowError(data.error);
                        return;
                    }

                    state.tl.frames = data.frames || [];
                    if (!state.tl.frames.length) {
                        tlShowError('No images found for this date range.');
                        return;
                    }

                    setTlProgress(true, `Found ${state.tl.frames.length} frames. Loading images…`, 5);
                    state.tl.loaded = await preloadFrames(state.tl.frames, (done, total) => {
                        setTlProgress(true, `Loading images… ${done}/${total}`, 5 + Math.round((done /
                            total) * 75), `${total - done} remaining`);
                    });

                    setTlProgress(true, 'Generating MP4…', 82);
                    showTlSaveStatus('uploading');

                    try {
                        const result = await sendFramesToServer(state.tl.frames, from, to, delay);
                        showTlSaveStatus('done', '', result.url, result.filename);
                        tlRenderVideoWrap(result.url, result.filename);
                    } catch (e) {
                        showTlSaveStatus('error', e.message);
                    }

                    setTlProgress(false);
                    const scrubber = el('tl-scrubber');
                    scrubber.max = state.tl.frames.length - 1;
                    scrubber.value = 0;
                    buildFilmstrip('tl-filmstrip', state.tl.frames, i => {
                        state.tl.index = i;
                        tlDrawFrame(i);
                        tlSyncScrubber();
                    });
                    tlDrawFrame(0);

                } catch (e) {
                    tlShowError('Failed: ' + e.message);
                }
            }







            async function sendFramesToServer(frames, dateFrom, dateTo, frameDelay) {
                const res = await fetch(`{{ route('company.api.timelapse.upload') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        project_id: state.projectId,
                        date_from: dateFrom,
                        date_to: dateTo,
                        frame_delay: frameDelay,
                        frames: frames.map(f => ({
                            path: f.path,
                            filename: f.filename,
                            timestamp: f.timestamp
                        })),
                    }),
                });
                if (!res.ok) {
                    const err = await res.json().catch(() => ({
                        error: 'HTTP ' + res.status
                    }));
                    throw new Error(err.error || 'Server error');
                }
                const blob = await res.blob();
                const blobUrl = URL.createObjectURL(blob);
                return {
                    url: blobUrl,
                    filename: `timelapse_${dateFrom}_${dateTo}.mp4`
                };
            }

            function preloadFrames(frames, onProgress) {
                return new Promise(resolve => {
                    const imgs = new Array(frames.length);
                    let done = 0;
                    frames.forEach((f, i) => {
                        const img = new Image();
                        img.crossOrigin = 'anonymous';
                        img.onload = img.onerror = () => {
                            imgs[i] = img;
                            done++;
                            onProgress(done, frames.length);
                            if (done === frames.length) resolve(imgs);
                        };
                        img.src = f.url;
                    });
                });
            }

            function tlRenderVideoWrap(url, filename) {
                const wrap = el('tl-video-wrap');
                if (!wrap) return;
                wrap.classList.remove('hidden');
                wrap.innerHTML = `
            <div class="mt-3 rounded-xl overflow-hidden border border-secondary-container/60">
                <video controls autoplay loop playsinline class="w-full max-h-[360px] bg-black" src="${url}"></video>
                <div class="flex items-center justify-between px-3 py-2 border-t border-secondary-container/40 bg-surface-container">
                    <span class="text-[11px] font-mono text-text-muted truncate">${filename}</span>
                    <a href="${url}" download="${filename}"
                       class="flex items-center gap-1 text-[12px] font-semibold text-primary hover:underline shrink-0 ml-3">
                        <span class="material-symbols-outlined" style="font-size:15px">download</span>
                        Download MP4
                    </a>
                </div>
            </div>`;
            }

            // ─── Timelapse playback ───────────────────────────────────────
            function tlDrawFrame(i) {
                const f = state.tl.frames[i];
                const img = state.tl.loaded?.[i];
                const cv = tlCanvas();
                const ctx = tlCtx();
                if (img && img.naturalWidth) {
                    cv.width = img.naturalWidth;
                    cv.height = img.naturalHeight;
                    ctx.drawImage(img, 0, 0);
                } else {
                    ctx.fillStyle = '#111';
                    ctx.fillRect(0, 0, cv.width, cv.height);
                    ctx.fillStyle = '#555';
                    ctx.font = '16px monospace';
                    ctx.textAlign = 'center';
                    ctx.fillText('Frame unavailable', cv.width / 2, cv.height / 2);
                }
                if (f) {
                    el('tl-ts').textContent = f.timestamp ? fmtTime(f.timestamp) : (f.filename || '');
                    el('tl-counter').textContent = `${i + 1} / ${state.tl.frames.length}`;
                }
                el('tl-scrubber').value = i;
                document.querySelectorAll('#tl-filmstrip img').forEach((t, idx) => {
                    t.classList.toggle('ring-2', idx === i);
                    t.classList.toggle('ring-primary', idx === i);
                    t.classList.toggle('opacity-100', idx === i);
                    if (idx === i) t.scrollIntoView({
                        behavior: 'smooth',
                        inline: 'center',
                        block: 'nearest'
                    });
                });
            }

            function togglePlay() {
                state.tl.playing ? tlStop() : tlStart();
            }

            function tlSyncScrubber() {
                el('tl-scrubber').value = state.tl.index;
            }

            function tlStart() {
                if (!state.tl.frames.length) return;
                state.tl.playing = true;
                el('tl-play-btn').innerHTML =
                    '<span class="material-symbols-outlined" style="font-size:18px">pause</span>';
                state.tl.timer = setInterval(() => {
                    state.tl.index = (state.tl.index + 1) % state.tl.frames.length;
                    tlDrawFrame(state.tl.index);
                }, state.tl.speed);
            }

            function tlStop() {
                state.tl.playing = false;
                el('tl-play-btn').innerHTML =
                    '<span class="material-symbols-outlined" style="font-size:18px">play_arrow</span>';
                clearInterval(state.tl.timer);
            }

            function tlSeek(v) {
                state.tl.index = parseInt(v);
                tlDrawFrame(state.tl.index);
            }

            function tlSkip(n) {
                state.tl.index = Math.max(0, Math.min(state.tl.frames.length - 1, state.tl.index + n));
                tlDrawFrame(state.tl.index);
            }

            function tlChangeSpeed(v) {
                state.tl.speed = parseInt(v);
                if (state.tl.playing) {
                    tlStop();
                    tlStart();
                }
            }

            // ─── Timelapse UI helpers ─────────────────────────────────────
            function tlResetStatusUI() {
                const statusEl = el('tl-save-status');
                const dlBtn = el('tl-download-btn');
                if (statusEl) {
                    statusEl.classList.add('hidden');
                    statusEl.classList.remove('flex');
                }
                if (dlBtn) {
                    dlBtn.classList.add('hidden');
                    dlBtn.classList.remove('flex');
                }
                const wrap = el('tl-video-wrap');
                if (wrap) {
                    wrap.classList.add('hidden');
                    wrap.innerHTML = '';
                }
            }

            function setTlProgress(visible, label = '', pct = 0, sub = '') {
                el('tl-progress-wrap').classList.toggle('hidden', !visible);
                el('tl-loading-overlay').classList.toggle('hidden', !visible);
                if (visible) {
                    el('tl-progress-label').textContent = label;
                    el('tl-progress-pct').textContent = pct + '%';
                    el('tl-progress-bar').style.width = pct + '%';
                    el('tl-progress-sub').textContent = sub;
                    el('tl-loading-msg').textContent = label;
                }
            }

            function tlShowError(msg) {
                setTlProgress(false);
                const cv = tlCanvas();
                const ctx = tlCtx();
                ctx.fillStyle = '#111';
                ctx.fillRect(0, 0, cv.width, cv.height);
                ctx.fillStyle = '#ef4444';
                ctx.font = '16px monospace';
                ctx.textAlign = 'center';
                ctx.fillText(msg, cv.width / 2, cv.height / 2);
            }

            function showTlSaveStatus(st, msg = '', downloadUrl = '', filename = '') {
                const statusEl = el('tl-save-status');
                const dlBtn = el('tl-download-btn');
                if (statusEl) {
                    statusEl.classList.add('hidden');
                    statusEl.classList.remove('flex');
                }
                if (dlBtn) {
                    dlBtn.classList.add('hidden');
                    dlBtn.classList.remove('flex');
                }

                if (st === 'done' && downloadUrl && dlBtn) {
                    dlBtn.href = downloadUrl;
                    dlBtn.download = filename || 'timelapse.mp4';
                    dlBtn.classList.remove('hidden');
                    dlBtn.classList.add('flex');
                    return;
                }

                if (!statusEl) return;
                const map = {
                    uploading: ['border-amber-300 bg-amber-50 text-amber-700', 'movie', 'Generating MP4…'],
                    error: ['border-red-300 bg-red-50 text-red-700', 'error', msg || 'Generation failed'],
                };
                const [cls, ic, tx] = map[st] || map.error;
                statusEl.className =
                    `flex items-center gap-1.5 text-[11px] font-mono px-3 py-1.5 rounded-lg border ${cls}`;
                el('tl-save-icon').textContent = ic;
                el('tl-save-text').textContent = tx;
            }

            // ─── Filmstrip ────────────────────────────────────────────────
            function buildFilmstrip(id, imgs, onClickFn) {
                const filmEl = el(id);
                if (!imgs.length) {
                    filmEl.innerHTML =
                        '<span class="text-[10px] text-text-muted font-mono flex items-center h-10">No images</span>';
                    return;
                }
                filmEl.innerHTML = imgs.map((f, i) => `
            <img src="${f.url}" alt="${f.filename || f.name}" loading="lazy"
                class="h-10 w-16 object-cover rounded shrink-0 opacity-60 hover:opacity-100 transition-opacity cursor-pointer"
                onclick="(${onClickFn.toString()})(${i})">`).join('');
            }

            // ═══════════════════════════════════════════════════════════════
            // COMPARISON
            // ═══════════════════════════════════════════════════════════════
            function openComparison() {
                if (state.selected.size !== 2) return;
                const [a, b] = [...state.selected];
                const imgA = state.allItems[a];
                const imgB = state.allItems[b];

                el('cmp-modal-meta').textContent = `${imgA.name}  ⇄  ${imgB.name}`;
                el('cmp-img-a').src = imgA.url;
                el('cmp-img-b').src = imgB.url;
                el('cmp-split-a').src = imgA.url;
                el('cmp-split-b').src = imgB.url;
                el('cmp-label-a').textContent = imgA.timestamp ? fmtDateTime(imgA.timestamp) : imgA.name;
                el('cmp-label-b').textContent = imgB.timestamp ? fmtDateTime(imgB.timestamp) : imgB.name;
                el('cmp-split-label-a').textContent = imgA.timestamp ? fmtDateTime(imgA.timestamp) : imgA.name;
                el('cmp-split-label-b').textContent = imgB.timestamp ? fmtDateTime(imgB.timestamp) : imgB.name;

                el('modal-comparison').classList.remove('hidden');

                requestAnimationFrame(() => {
                    el('cmp-img-a').style.clipPath = 'inset(0 50% 0 0)';
                    el('cmp-divider').style.left = '50%';
                    el('cmp-handle').style.left = '50%';
                    el('cmp-handle').style.transform = 'translate(-50%,-50%)';
                });

                const probe = new Image();
                probe.onload = () => {
                    const sliderWrap = el('cmp-slider-view');
                    const maxW = sliderWrap.offsetWidth;
                    const h = Math.max(500, Math.min(
                        Math.round(maxW * probe.naturalHeight / probe.naturalWidth),
                        Math.round(window.innerHeight * 0.75)
                    ));
                    sliderWrap.style.height = h + 'px';
                    el('cmp-split-view').style.height = h + 'px';
                };
                probe.src = imgA.url;
            }

            function setCmpMode(mode) {
                state.cmp.mode = mode;
                el('cmp-slider-view').classList.toggle('hidden', mode !== 'slider');
                el('cmp-split-view').classList.toggle('hidden', mode !== 'split');
                ['slider', 'split'].forEach(m => {
                    el(`cmp-tab-${m}`).classList.toggle('border-primary', m === mode);
                    el(`cmp-tab-${m}`).classList.toggle('text-primary', m === mode);
                    el(`cmp-tab-${m}`).classList.toggle('border-transparent', m !== mode);
                    el(`cmp-tab-${m}`).classList.toggle('text-text-muted', m !== mode);
                });
            }

            // ─── Comparison drag slider ───────────────────────────────────
            (function initCmpSlider() {
                let dragging = false;
                const wrap = el('cmp-slider-view');
                if (!wrap) return;

                function update(x) {
                    const r = wrap.getBoundingClientRect();
                    if (r.width === 0) return;
                    const pct = Math.max(0, Math.min(100, (x - r.left) / r.width * 100));
                    el('cmp-img-a').style.clipPath = `inset(0 ${100 - pct}% 0 0)`;
                    el('cmp-divider').style.left = `${pct}%`;
                    el('cmp-handle').style.left = `${pct}%`;
                }

                wrap.addEventListener('mousedown', e => {
                    dragging = true;
                    update(e.clientX);
                    e.preventDefault();
                });
                wrap.addEventListener('touchstart', e => {
                    dragging = true;
                    update(e.touches[0].clientX);
                    e.preventDefault();
                });
                window.addEventListener('mousemove', e => {
                    if (dragging) update(e.clientX);
                });
                window.addEventListener('touchmove', e => {
                    if (dragging) update(e.touches[0].clientX);
                }, {
                    passive: true
                });
                window.addEventListener('mouseup', () => dragging = false);
                window.addEventListener('touchend', () => dragging = false);
            })();

            // ═══════════════════════════════════════════════════════════════
            // EXPOSE GLOBALS (called from inline HTML onclick attributes)
            // ═══════════════════════════════════════════════════════════════
            Object.assign(window, {
                setTlSpeed,
                selectProject,
                refreshBrowser,
                browsePath,
                setView,
                sortFiles,
                toggleSelect,
                openLightbox,
                lightboxNav,
                openTimelapse,
                openTlConfig,
                toggleTlSave,
                updateTlSummary,
                startTimelapse,
                togglePlay,
                tlSeek,
                tlSkip,
                tlChangeSpeed,
                openComparison,
                setCmpMode,
                closeModal,
            });

        });
    </script>
@endsection
