document.addEventListener("DOMContentLoaded", () => {
    // ─── State ───────────────────────────────────────────────────────────────────
    let state = {
        projectId: null,
        projectName: "",
        currentPath: "",
        date: "",
        files: [],
        folders: [],
        allItems: [],
        viewMode: "grid",
        sortMode: "time-asc",
        selected: new Set(),
        lightboxIndex: 0,
        tl: {
            frames: [],
            index: 0,
            playing: false,
            timer: null,
            speed: 100,
            loaded: null,
        },
        cmp: {
            mode: "slider",
        },
    };

    // ─── Sidebar ──────────────────────────────────────────────────────────────────
    function selectProject(projectId, projectName) {
        state.projectId = projectId;
        state.projectName = projectName;
        state.date = document.getElementById("filter-date").value;
        document
            .querySelectorAll(".project-item")
            .forEach((b) => b.classList.remove("selected"));
        document
            .getElementById(`proj-btn-${projectId}`)
            .classList.add("selected");
        document.getElementById("btn-timelapse").disabled = false;
        document.getElementById("footer-camera").textContent =
            `📁 ${projectName}`;
        document.getElementById("ftp-path-display").textContent =
            `project/${projectId}`;
        state.selected.clear();
        updateSelectionUI();
        browsePath("");
    }

    function refreshBrowser() {
        state.date = document.getElementById("filter-date").value;
        if (state.projectId) browsePath(state.currentPath);
    }

    // ─── FTP Browser ──────────────────────────────────────────────────────────────
    async function browsePath(subPath) {
        if (!state.projectId) return;
        state.currentPath = subPath;
        showState("loading");
        try {
            const params = new URLSearchParams({
                project_id: state.projectId,
                path: subPath,
                date: state.date,
            });
            const res = await fetch(
                `{{ route('company.api.browse') }}?${params}`,
                {
                    headers: {
                        Accept: "application/json",
                    },
                },
            );
            const data = await res.json();
            if (data.error) {
                showError(data.error, data.path);
                return;
            }
            state.folders = data.folders || [];
            state.files = data.images || [];
            state.allItems = [...state.files];
            state.selected.clear();
            updateSelectionUI();
            updateBreadcrumb(data.path);
            document.getElementById("status-path").textContent = data.path;
            document.getElementById("status-count").textContent =
                `${data.total} items (${state.folders.length} folders, ${state.files.length} images)`;
            document.getElementById("footer-info").textContent =
                `${state.files.length} image(s) · ${state.projectName}`;
            renderExplorer();
        } catch (e) {
            showError("Failed to connect to FTP: " + e.message);
        }
    }

    function renderExplorer() {
        sortItems();
        state.viewMode === "grid" ? renderGrid() : renderList();
    }

    function sortItems() {
        const s = state.sortMode;
        state.allItems = [...state.files].sort((a, b) => {
            if (s === "time-asc")
                return (a.timestamp || 0) - (b.timestamp || 0);
            if (s === "time-desc")
                return (b.timestamp || 0) - (a.timestamp || 0);
            return a.name.localeCompare(b.name);
        });
    }

    function renderGrid() {
        showState("grid");
        const c = document.getElementById("grid-container");
        const folderHtml = state.folders
            .map(
                (f) => `
        <button onclick="browsePath('${f.path}')"
            class="explorer-item flex flex-col items-center gap-2 p-3 rounded-xl border border-secondary-container/60 hover:border-primary/40 hover:bg-primary/5 transition-all text-left group">
            <span class="material-symbols-outlined text-amber-400 text-4xl">folder</span>
            <span class="text-[11px] font-semibold text-on-surface text-center break-all leading-tight line-clamp-2">${f.name}</span>
        </button>`,
            )
            .join("");
        const imgHtml = state.allItems
            .map(
                (f, i) => `
        <div id="img-card-${i}"
            class="explorer-item relative flex flex-col rounded-xl border-2 ${state.selected.has(i) ? "border-primary ring-2 ring-primary/30" : "border-secondary-container/60"} hover:border-primary/40 hover:shadow-md transition-all overflow-hidden group cursor-pointer"
            onclick="openLightbox(${i})">
            <div class="aspect-video bg-surface-container overflow-hidden relative">
                <img src="${f.url}" alt="${f.name}" loading="lazy"
                    class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                    onerror="this.parentElement.innerHTML='<div class=\'w-full h-full flex items-center justify-center text-text-muted text-3xl\'>🖼</div>'">
                <div class="item-actions absolute top-1.5 right-1.5 flex gap-1">
                    <button onclick="event.stopPropagation();toggleSelect(${i})"
                        class="w-6 h-6 rounded-full ${state.selected.has(i) ? "bg-primary" : "bg-black/60"} flex items-center justify-center text-white text-[10px] hover:bg-primary transition-colors">
                        <span class="material-symbols-outlined" style="font-size:13px">${state.selected.has(i) ? "check_circle" : "radio_button_unchecked"}</span>
                    </button>
                </div>
                ${state.selected.has(i) ? `<div class="absolute top-1.5 left-1.5 bg-primary text-white text-[9px] font-bold rounded-full w-5 h-5 flex items-center justify-center">${[...state.selected].indexOf(i) + 1}</div>` : ""}
            </div>
            <div class="px-2 py-1.5 bg-surface-white">
                <p class="text-[10px] font-mono text-on-surface-variant truncate">${f.name}</p>
                ${f.timestamp ? `<p class="text-[9px] text-text-muted font-mono">${fmtTime(f.timestamp)}</p>` : ""}
            </div>
        </div>`,
            )
            .join("");
        c.innerHTML = folderHtml + imgHtml;
        if (!state.folders.length && !state.allItems.length) showState("empty");
    }

    function renderList() {
        showState("list");
        const c = document.getElementById("list-container");
        const folderRows = state.folders
            .map(
                (f) => `
        <div class="explorer-item flex items-center gap-3 px-4 py-2.5 hover:bg-surface-container-low/60 transition-colors cursor-pointer" onclick="browsePath('${f.path}')">
            <span class="material-symbols-outlined text-amber-400 w-8 text-center shrink-0">folder</span>
            <span class="flex-1 text-[13px] font-semibold text-on-surface truncate">${f.name}</span>
            <span class="w-[120px] text-[11px] font-mono text-text-muted">—</span>
            <span class="w-[100px] text-[11px] font-mono text-text-muted">—</span>
            <span class="w-[80px] text-[11px] font-mono text-text-muted text-right">Folder</span>
        </div>`,
            )
            .join("");
        const imgRows = state.allItems
            .map(
                (f, i) => `
        <div id="img-row-${i}"
            class="explorer-item flex items-center gap-3 px-4 py-2 transition-colors cursor-pointer group ${state.selected.has(i) ? "bg-primary/5 border-l-2 border-primary" : "hover:bg-surface-container-low/60"}"
            onclick="openLightbox(${i})">
            <div class="w-8 h-8 rounded overflow-hidden shrink-0 bg-surface-container relative">
                <img src="${f.url}" class="w-full h-full object-cover" loading="lazy" alt="">
                ${state.selected.has(i) ? `<div class="absolute inset-0 bg-primary/60 flex items-center justify-center text-white text-[9px] font-bold">${[...state.selected].indexOf(i) + 1}</div>` : ""}
            </div>
            <span class="flex-1 text-[12px] font-mono text-on-surface truncate">${f.name}</span>
            <span class="w-[120px] text-[11px] font-mono text-text-muted">${f.timestamp ? fmtDateTime(f.timestamp) : "—"}</span>
            <span class="w-[100px] text-[11px] font-mono text-text-muted">${f.size || "—"}</span>
            <span class="w-[80px] text-[11px] font-mono text-text-muted text-right">
                <button onclick="event.stopPropagation();toggleSelect(${i})" class="hover:text-primary ${state.selected.has(i) ? "text-primary" : ""}">
                    <span class="material-symbols-outlined" style="font-size:16px">${state.selected.has(i) ? "check_circle" : "radio_button_unchecked"}</span>
                </button>
            </span>
        </div>`,
            )
            .join("");
        c.innerHTML = folderRows + imgRows;
        if (!state.folders.length && !state.allItems.length) showState("empty");
    }

    // ─── View / Sort ──────────────────────────────────────────────────────────────
    function setView(mode) {
        state.viewMode = mode;
        document
            .getElementById("btn-view-grid")
            .classList.toggle("active-view", mode === "grid");
        document
            .getElementById("btn-view-list")
            .classList.toggle("active-view", mode === "list");
        document
            .getElementById("list-header")
            .classList.toggle("hidden", mode !== "list");
        renderExplorer();
    }

    function sortFiles() {
        state.sortMode = document.getElementById("sort-select").value;
        renderExplorer();
    }

    // ─── Breadcrumb ───────────────────────────────────────────────────────────────
    function updateBreadcrumb(path) {
        const parts = path.split("/").filter(Boolean);
        const bc = document.getElementById("breadcrumb");
        let html = `<button onclick="browsePath('')" class="hover:text-primary transition-colors text-text-muted"><span class="material-symbols-outlined" style="font-size:15px">home</span></button>`;
        let built = "";
        parts.forEach((p, i) => {
            built += (i === 0 ? "" : "/") + p;
            const snap = built;
            html += `<span class="text-text-muted mx-1">/</span>`;
            html +=
                i === parts.length - 1
                    ? `<span class="text-on-surface font-semibold">${p}</span>`
                    : `<button onclick="browsePath('${snap}')" class="text-text-muted hover:text-primary transition-colors">${p}</button>`;
        });
        bc.innerHTML = html;
    }

    // ─── Selection ────────────────────────────────────────────────────────────────
    function toggleSelect(i) {
        state.selected.has(i)
            ? state.selected.delete(i)
            : state.selected.add(i);
        updateSelectionUI();
        renderExplorer();
    }

    function updateSelectionUI() {
        const count = state.selected.size;
        const badge = document.getElementById("btn-compare-badge");
        const btn = document.getElementById("btn-compare");
        const status = document.getElementById("status-selected");
        if (count === 0) {
            badge.classList.add("hidden");
            btn.disabled = true;
            status.classList.add("hidden");
        } else if (count === 2) {
            badge.textContent = "2";
            badge.classList.remove("hidden");
            btn.disabled = false;
            status.classList.remove("hidden");
            status.textContent = "2 selected — ready to compare";
            status.className = "text-primary font-semibold";
        } else {
            badge.textContent = count;
            badge.classList.remove("hidden");
            btn.disabled = true;
            status.classList.remove("hidden");
            status.textContent =
                count === 1
                    ? "1 selected — select 1 more to compare"
                    : `${count} selected — select exactly 2 to compare`;
            status.className = "text-amber-500 font-semibold";
        }
    }

    // ─── State helpers ────────────────────────────────────────────────────────────
    function showState(s) {
        [
            "state-empty",
            "state-loading",
            "grid-container",
            "list-container",
        ].forEach((id) => document.getElementById(id).classList.add("hidden"));
        document.getElementById("list-header").classList.add("hidden");
        if (s === "empty") {
            document.getElementById("state-empty").classList.remove("hidden");
            return;
        }
        if (s === "loading") {
            document.getElementById("state-loading").classList.remove("hidden");
            return;
        }
        if (s === "grid") {
            document
                .getElementById("grid-container")
                .classList.remove("hidden");
            return;
        }
        if (s === "list") {
            document
                .getElementById("list-container")
                .classList.remove("hidden");
            document.getElementById("list-header").classList.remove("hidden");
        }
    }

    function showError(msg, path = "") {
        showState("empty");
        document.getElementById("state-empty").innerHTML = `
        <span class="material-symbols-outlined text-5xl opacity-30 text-danger">error</span>
        <p class="text-[14px] font-semibold text-danger">FTP Error</p>
        <p class="text-[12px] font-mono text-text-muted max-w-sm text-center">${msg}</p>
        ${path ? `<p class="text-[11px] font-mono text-text-muted opacity-60">${path}</p>` : ""}`;
    }

    // ─── Lightbox ─────────────────────────────────────────────────────────────────
    function openLightbox(index) {
        state.lightboxIndex = index;
        renderLightbox();
        document.getElementById("modal-lightbox").classList.remove("hidden");
    }

    function renderLightbox() {
        const f = state.allItems[state.lightboxIndex];
        if (!f) return;
        document.getElementById("lightbox-img").src = f.url;
        document.getElementById("lightbox-label").textContent =
            `${f.name}${f.timestamp ? "  ·  " + fmtDateTime(f.timestamp) : ""}  (${state.lightboxIndex + 1} / ${state.allItems.length})`;
    }

    function lightboxNav(dir) {
        state.lightboxIndex =
            (state.lightboxIndex + dir + state.allItems.length) %
            state.allItems.length;
        renderLightbox();
    }

    // ─── TIMELAPSE ────────────────────────────────────────────────────────────────
    let tlSaveToFtp = true;

    function openTimelapse() {
        if (!state.projectId) return;
        openTlConfig();
    }

    function openTlConfig() {
        const today = document.getElementById("filter-date").value;
        document.getElementById("tl-date-from").value = today;
        document.getElementById("tl-date-to").value = today;
        updateTlSummary();
        document.getElementById("modal-tl-config").classList.remove("hidden");
    }

    function toggleTlSave() {
        tlSaveToFtp = !tlSaveToFtp;
        document.getElementById("tl-save-toggle").style.backgroundColor =
            tlSaveToFtp ? "var(--color-primary,#006162)" : "#9ca3af";
        document.getElementById("tl-save-knob").style.transform = tlSaveToFtp
            ? "translateX(0)"
            : "translateX(-20px)";
        document.getElementById("tl-save-label").textContent = tlSaveToFtp
            ? "Yes"
            : "No";
    }

    function updateTlSummary() {
        const from = document.getElementById("tl-date-from").value;
        const to = document.getElementById("tl-date-to").value;
        const frames =
            parseInt(document.getElementById("tl-max-frames").value) || 120;
        const delay =
            parseInt(document.getElementById("tl-frame-delay").value) || 100;
        const el = document.getElementById("tl-config-summary");
        if (!from || !to) {
            el.textContent = "Select dates to see frame estimate";
            return;
        }
        const days = Math.max(
            1,
            Math.round((new Date(to) - new Date(from)) / 86400000) + 1,
        );
        el.textContent = `${days} day(s) · up to ${frames} frames · ~${((frames * delay) / 1000).toFixed(1)}s playback`;
    }

    ["tl-date-from", "tl-date-to", "tl-max-frames", "tl-frame-delay"].forEach(
        (id) =>
            document
                .getElementById(id)
                ?.addEventListener("input", updateTlSummary),
    );

    async function sendFramesToServer(frames, dateFrom, dateTo, frameDelay) {
        const res = await fetch(`{{ route('company.api.timelapse.upload') }}`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector(
                    'meta[name="csrf-token"]',
                ).content,
            },
            body: JSON.stringify({
                project_id: state.projectId,
                date_from: dateFrom,
                date_to: dateTo,
                frame_delay: frameDelay,
                frames: frames.map((f) => ({
                    path: f.path,
                    filename: f.filename,
                    timestamp: f.timestamp,
                })),
            }),
        });

        if (!res.ok) {
            const err = await res.json().catch(() => ({
                error: "HTTP " + res.status,
            }));
            throw new Error(err.error || "Server error");
        }

        // Response is the MP4 binary — create a blob URL for playback + download
        const blob = await res.blob();
        const blobUrl = URL.createObjectURL(blob);
        const filename = `timelapse_${dateFrom}_${dateTo}.mp4`;

        return {
            url: blobUrl,
            filename,
        };
    }
    async function startTimelapse() {
        const from = document.getElementById("tl-date-from").value;
        const to = document.getElementById("tl-date-to").value;
        const maxFrames =
            parseInt(document.getElementById("tl-max-frames").value) || 120;
        const delay =
            parseInt(document.getElementById("tl-frame-delay").value) || 100;
        if (!from || !to) {
            alert("Please select a date range.");
            return;
        }

        closeModal("modal-tl-config");
        document.getElementById("modal-timelapse").classList.remove("hidden");
        document.getElementById("tl-modal-meta").textContent =
            `${state.projectName} · ${from === to ? from : from + " → " + to}`;
        tlStop();
        const sav_btn = document.getElementById("tl-save-status");
        const dlBtn = document.getElementById("tl-download-btn");
        if (dlBtn && sav_btn) {
            sav_btn.classList.add("hidden");
            sav_btn.classList.remove("flex");
            dlBtn.classList.add("hidden");
            dlBtn.classList.remove("flex");
        }
        state.tl = {
            ...state.tl,
            frames: [],
            index: 0,
            playing: false,
            speed: delay,
            loaded: null,
        };
        setTlProgress(true, "Fetching frame list from FTP…", 0);

        try {
            const params = new URLSearchParams({
                project_id: state.projectId,
                date_from: from,
                date_to: to,
                max_frames: maxFrames,
            });
            const res = await fetch(
                `{{ route('company.api.timelapse') }}?${params}`,
                {
                    headers: {
                        Accept: "application/json",
                    },
                },
            );
            const data = await res.json();
            if (data.error) {
                tlShowError(data.error);
                return;
            }

            state.tl.frames = data.frames || [];
            if (!state.tl.frames.length) {
                tlShowError("No images found for this date range.");
                return;
            }

            setTlProgress(
                true,
                `Found ${state.tl.frames.length} frames. Loading images…`,
                5,
            );
            const loaded = await preloadFrames(
                state.tl.frames,
                (done, total) => {
                    setTlProgress(
                        true,
                        `Loading images… ${done}/${total}`,
                        5 + Math.round((done / total) * 75),
                        `${total - done} remaining`,
                    );
                },
            );
            state.tl.loaded = loaded;

            setTlProgress(true, "Generating MP4…", 82);
            showTlSaveStatus("uploading");
            try {
                const result = await sendFramesToServer(
                    state.tl.frames,
                    from,
                    to,
                    delay,
                );
                showTlSaveStatus("done", "", result.url, result.filename);

                const wrap = document.getElementById("tl-video-wrap");
                wrap.classList.remove("hidden");
                wrap.innerHTML = `
        <div class="mt-3 rounded-xl overflow-hidden border border-secondary-container/60">
            <video controls autoplay loop playsinline class="w-full max-h-[360px] bg-black" src="${result.url}"></video>
            <div class="flex items-center justify-between px-3 py-2 border-t border-secondary-container/40 bg-surface-container">
                <span class="text-[11px] font-mono text-text-muted truncate">${result.filename}</span>
                <a href="${result.url}" download="${result.filename}"
                   class="flex items-center gap-1 text-[12px] font-semibold text-primary hover:underline shrink-0 ml-3">
                    <span class="material-symbols-outlined" style="font-size:15px">download</span>
                    Download MP4
                </a>
            </div>
        </div>`;
            } catch (e) {
                showTlSaveStatus("error", e.message);
            }

            setTlProgress(false);
            const scrubber = document.getElementById("tl-scrubber");
            scrubber.max = state.tl.frames.length - 1;
            scrubber.value = 0;
            buildFilmstrip("tl-filmstrip", state.tl.frames, (i) => {
                state.tl.index = i;
                tlDrawFrame(i);
                tlSyncScrubber();
            });
            tlDrawFrame(0);
        } catch (e) {
            tlShowError("Failed: " + e.message);
        }
    }

    function showTlVideo(url, filename) {
        const wrap = document.getElementById("tl-video-wrap");
        if (!wrap) return;
        wrap.classList.remove("hidden");
        wrap.innerHTML = `
        <div class="border border-secondary-container/60 rounded-xl overflow-hidden bg-surface-container mt-3">
            <video controls autoplay loop class="w-full max-h-[400px] bg-black"
                   src="${url}"
                   onerror="this.parentElement.innerHTML='<p class=\'text-[12px] text-danger p-4\'>Video could not be loaded.</p>'">
            </video>
            <div class="flex items-center justify-between px-3 py-2 border-t border-secondary-container/40">
                <span class="text-[11px] font-mono text-text-muted truncate">${filename}</span>
                <a href="${url}" download="${filename}"
                   class="flex items-center gap-1.5 text-[12px] font-semibold text-primary hover:underline shrink-0 ml-3">
                    <span class="material-symbols-outlined" style="font-size:15px">download</span>
                    Download MP4
                </a>
            </div>
        </div>`;
    }

    function preloadFrames(frames, onProgress) {
        return new Promise((resolve) => {
            const imgs = new Array(frames.length);
            let done = 0;
            frames.forEach((f, i) => {
                const img = new Image();
                img.crossOrigin = "anonymous";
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
            ctx.fillStyle = "#111";
            ctx.fillRect(0, 0, cv.width, cv.height);
            ctx.fillStyle = "#555";
            ctx.font = "16px monospace";
            ctx.textAlign = "center";
            ctx.fillText("Frame unavailable", cv.width / 2, cv.height / 2);
        }
        if (f) {
            document.getElementById("tl-ts").textContent = f.timestamp
                ? fmtTime(f.timestamp)
                : f.filename || "";
            document.getElementById("tl-counter").textContent =
                `${i + 1} / ${state.tl.frames.length}`;
        }
        document.getElementById("tl-scrubber").value = i;
        document.querySelectorAll("#tl-filmstrip img").forEach((t, idx) => {
            t.classList.toggle("ring-2", idx === i);
            t.classList.toggle("ring-primary", idx === i);
            t.classList.toggle("opacity-100", idx === i);
            if (idx === i)
                t.scrollIntoView({
                    behavior: "smooth",
                    inline: "center",
                    block: "nearest",
                });
        });
    }

    function togglePlay() {
        state.tl.playing ? tlStop() : tlStart();
    }

    function tlSyncScrubber() {
        document.getElementById("tl-scrubber").value = state.tl.index;
    }

    function tlStart() {
        if (!state.tl.frames.length) return;
        state.tl.playing = true;
        document.getElementById("tl-play-btn").innerHTML =
            '<span class="material-symbols-outlined" style="font-size:18px">pause</span>';
        state.tl.timer = setInterval(() => {
            state.tl.index = (state.tl.index + 1) % state.tl.frames.length;
            tlDrawFrame(state.tl.index);
        }, state.tl.speed);
    }

    function tlStop() {
        state.tl.playing = false;
        document.getElementById("tl-play-btn").innerHTML =
            '<span class="material-symbols-outlined" style="font-size:18px">play_arrow</span>';
        clearInterval(state.tl.timer);
    }

    function tlSeek(v) {
        state.tl.index = parseInt(v);
        tlDrawFrame(state.tl.index);
    }

    function tlSkip(n) {
        state.tl.index = Math.max(
            0,
            Math.min(state.tl.frames.length - 1, state.tl.index + n),
        );
        tlDrawFrame(state.tl.index);
    }

    function tlChangeSpeed(v) {
        state.tl.speed = parseInt(v);
        if (state.tl.playing) {
            tlStop();
            tlStart();
        }
    }

    function setTlProgress(visible, label = "", pct = 0, sub = "") {
        document
            .getElementById("tl-progress-wrap")
            .classList.toggle("hidden", !visible);
        document
            .getElementById("tl-loading-overlay")
            .classList.toggle("hidden", !visible);
        if (visible) {
            document.getElementById("tl-progress-label").textContent = label;
            document.getElementById("tl-progress-pct").textContent = pct + "%";
            document.getElementById("tl-progress-bar").style.width = pct + "%";
            document.getElementById("tl-progress-sub").textContent = sub;
            document.getElementById("tl-loading-msg").textContent = label;
        }
    }

    function tlShowError(msg) {
        setTlProgress(false);
        const cv = tlCanvas(),
            ctx = tlCtx();
        ctx.fillStyle = "#111";
        ctx.fillRect(0, 0, cv.width, cv.height);
        ctx.fillStyle = "#ef4444";
        ctx.font = "16px monospace";
        ctx.textAlign = "center";
        ctx.fillText(msg, cv.width / 2, cv.height / 2);
    }

    // NEW
    function showTlSaveStatus(st, msg = "", downloadUrl = "", filename = "") {
        const wrap = document.getElementById("tl-save-status");
        const dlBtn = document.getElementById("tl-download-btn");

        if (wrap) {
            wrap.classList.add("hidden");
            wrap.classList.remove("flex");
        }
        if (dlBtn) {
            dlBtn.classList.add("hidden");
            dlBtn.classList.remove("flex");
        }

        if (st === "done" && downloadUrl) {
            // Show download button instead of status badge
            wrap.classList.remove("flex");
            wrap.classList.add("hidden");
            dlBtn.href = downloadUrl;
            dlBtn.download = filename || "timelapse.mp4";
            dlBtn.classList.remove("hidden");
            dlBtn.classList.add("flex");
            return;
        }

        wrap.classList.remove("hidden");
        wrap.classList.add("flex");
        const map = {
            uploading: [
                "border-amber-300 bg-amber-50 text-amber-700",
                "movie",
                "Generating MP4…",
            ],
            error: [
                "border-red-300 bg-red-50 text-red-700",
                "error",
                msg || "Generation failed",
            ],
        };
        const [cls, ic, tx] = map[st] || map.error;
        wrap.className = `flex items-center gap-1.5 text-[11px] font-mono px-3 py-1.5 rounded-lg border ${cls}`;
        document.getElementById("tl-save-icon").textContent = ic;
        document.getElementById("tl-save-text").textContent = tx;
    }

    const tlCanvas = () => document.getElementById("tl-canvas");
    const tlCtx = () => tlCanvas().getContext("2d");

    function tlMsg(msg) {
        const cv = tlCanvas(),
            ctx = tlCtx();
        ctx.fillStyle = "#111";
        ctx.fillRect(0, 0, cv.width, cv.height);
        ctx.fillStyle = "#555";
        ctx.font = "18px monospace";
        ctx.textAlign = "center";
        ctx.fillText(msg, cv.width / 2, cv.height / 2);
    }

    // ─── Comparison ───────────────────────────────────────────────────────────────
    function openComparison() {
        if (state.selected.size !== 2) return;
        const [a, b] = [...state.selected];
        const imgA = state.allItems[a],
            imgB = state.allItems[b];
        document.getElementById("cmp-modal-meta").textContent =
            `${imgA.name}  ⇄  ${imgB.name}`;
        document.getElementById("cmp-img-a").src = imgA.url;
        document.getElementById("cmp-img-b").src = imgB.url;
        document.getElementById("cmp-split-a").src = imgA.url;
        document.getElementById("cmp-split-b").src = imgB.url;
        document.getElementById("cmp-label-a").textContent = imgA.timestamp
            ? fmtDateTime(imgA.timestamp)
            : imgA.name;
        document.getElementById("cmp-label-b").textContent = imgB.timestamp
            ? fmtDateTime(imgB.timestamp)
            : imgB.name;
        document.getElementById("cmp-split-label-a").textContent =
            imgA.timestamp ? fmtDateTime(imgA.timestamp) : imgA.name;
        document.getElementById("cmp-split-label-b").textContent =
            imgB.timestamp ? fmtDateTime(imgB.timestamp) : imgB.name;
        document.querySelectorAll("#cmp-film-a, #cmp-film-b").forEach((el) => {
            const g = el.closest("div.grid");
            if (g) g.style.display = "none";
        });
        document.getElementById("modal-comparison").classList.remove("hidden");
        requestAnimationFrame(() => {
            document.getElementById("cmp-img-a").style.clipPath =
                "inset(0 50% 0 0)";
            document.getElementById("cmp-divider").style.left = "50%";
            document.getElementById("cmp-handle").style.left = "50%";
            document.getElementById("cmp-handle").style.transform =
                "translate(-50%,-50%)";
        });
        const probe = new Image();
        probe.onload = () => {
            const wrap = document.getElementById("cmp-slider-view");
            const maxW = wrap.offsetWidth;
            const h = Math.max(
                500,
                Math.min(
                    Math.round(
                        (maxW * probe.naturalHeight) / probe.naturalWidth,
                    ),
                    Math.round(window.innerHeight * 0.75),
                ),
            );
            wrap.style.height = h + "px";
            document.getElementById("cmp-split-view").style.height = h + "px";
        };
        probe.src = imgA.url;
    }

    function setCmpMode(mode) {
        state.cmp.mode = mode;
        document
            .getElementById("cmp-slider-view")
            .classList.toggle("hidden", mode !== "slider");
        document
            .getElementById("cmp-split-view")
            .classList.toggle("hidden", mode !== "split");
        ["slider", "split"].forEach((m) => {
            document
                .getElementById(`cmp-tab-${m}`)
                .classList.toggle("border-primary", m === mode);
            document
                .getElementById(`cmp-tab-${m}`)
                .classList.toggle("text-primary", m === mode);
            document
                .getElementById(`cmp-tab-${m}`)
                .classList.toggle("border-transparent", m !== mode);
            document
                .getElementById(`cmp-tab-${m}`)
                .classList.toggle("text-text-muted", m !== mode);
        });
    }

    // ─── Drag slider ──────────────────────────────────────────────────────────────
    (function () {
        let dragging = false;
        const wrap = document.getElementById("cmp-slider-view");

        function update(x) {
            const r = wrap.getBoundingClientRect();
            if (r.width === 0) return;
            const pct = Math.max(
                0,
                Math.min(100, ((x - r.left) / r.width) * 100),
            );
            document.getElementById("cmp-img-a").style.clipPath =
                `inset(0 ${100 - pct}% 0 0)`;
            document.getElementById("cmp-divider").style.left = `${pct}%`;
            document.getElementById("cmp-handle").style.left = `${pct}%`;
        }
        wrap.addEventListener("mousedown", (e) => {
            dragging = true;
            update(e.clientX);
            e.preventDefault();
        });
        wrap.addEventListener("touchstart", (e) => {
            dragging = true;
            update(e.touches[0].clientX);
            e.preventDefault();
        });
        window.addEventListener("mousemove", (e) => {
            if (dragging) update(e.clientX);
        });
        window.addEventListener(
            "touchmove",
            (e) => {
                if (dragging) update(e.touches[0].clientX);
            },
            {
                passive: true,
            },
        );
        window.addEventListener("mouseup", () => (dragging = false));
        window.addEventListener("touchend", () => (dragging = false));
    })();

    // ─── Filmstrip helper ─────────────────────────────────────────────────────────
    function buildFilmstrip(id, imgs, onClickFn) {
        const el = document.getElementById(id);
        if (!imgs.length) {
            el.innerHTML =
                '<span class="text-[10px] text-text-muted font-mono flex items-center h-10">No images</span>';
            return;
        }
        el.innerHTML = imgs
            .map(
                (f, i) => `
        <img src="${f.url}" alt="${f.filename || f.name}" loading="lazy"
            class="h-10 w-16 object-cover rounded shrink-0 opacity-60 hover:opacity-100 transition-opacity cursor-pointer"
            onclick="(${onClickFn.toString()})(${i})">`,
            )
            .join("");
    }

    // ─── Modal ────────────────────────────────────────────────────────────────────
    function closeModal(id) {
        document.getElementById(id).classList.add("hidden");
        if (id === "modal-timelapse") tlStop();
    }
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape")
            [
                "modal-timelapse",
                "modal-comparison",
                "modal-lightbox",
                "modal-tl-config",
            ].forEach(closeModal);
        if (
            !document
                .getElementById("modal-lightbox")
                .classList.contains("hidden")
        ) {
            if (e.key === "ArrowLeft") lightboxNav(-1);
            if (e.key === "ArrowRight") lightboxNav(1);
        }
    });

    // ─── Utils ────────────────────────────────────────────────────────────────────
    function fmtTime(ts) {
        return new Date(ts * 1000).toLocaleTimeString();
    }

    function fmtDateTime(ts) {
        return new Date(ts * 1000).toLocaleString([], {
            dateStyle: "short",
            timeStyle: "short",
        });
    }
});
