// resources/js/datatable.js  (or paste in your app.js / layout <script>)

/**
 * initDataTable(selector, options)
 *
 * @param {string} selector   - CSS selector for the <table>  e.g. '#projectsTable'
 * @param {object} options    - Config object (all keys optional)
 *
 * options shape:
 * {
 *   pageLength     : number          – rows per page          (default: 15)
 *   order          : array           – DT order array         (default: [[0,'asc']])
 *   columnDefs     : array           – DT columnDefs          (default: last col non-sortable)
 *   noSortCols     : number[]        – column indexes to disable sort (shorthand)
 *   searching      : bool            (default: true)
 *   searchPlaceholder: string        (default: 'Search…')
 *   lengthChange   : bool            (default: true)
 *   filters        : [               – extra dropdown filters wired to columns
 *     { selector: '#mySelect', column: 4 }
 *   ]
 *   extraButtons   : string          – raw HTML injected into toolbar right side
 *   ajax           : string|object   – DT ajax option for server-side
 *   columns        : array           – DT columns option (required with ajax)
 *   serverSide     : bool            (default: false)
 *   language       : object          – override any DT language strings
 *   callbacks      : {
 *     initComplete : fn(settings, json)
 *     drawCallback : fn(settings)
 *     rowCallback  : fn(row, data, index)
 *   }
 * }
 *
 * @returns DataTables API instance
 */
window.initDataTable = function (selector, options = {}) {
    const $table = $(selector);
    if (!$table.length) {
        console.warn(`initDataTable: no element found for "${selector}"`);
        return null;
    }

    // ── Defaults ────────────────────────────────────────────────────────────
    const cfg = Object.assign(
        {
            pageLength: 15,
            order: [[0, "asc"]],
            columnDefs: null,
            noSortCols: [],
            searching: true,
            searchPlaceholder: "Search…",
            lengthChange: true,
            filters: [],
            extraButtons: "",
            ajax: null,
            columns: null,
            serverSide: false,
            language: {},
            callbacks: {},
        },
        options,
    );

    // ── Build columnDefs ────────────────────────────────────────────────────
    let columnDefs = cfg.columnDefs ?? [];

    // Auto-disable sort on last column if nothing specified
    if (!cfg.columnDefs && !cfg.noSortCols.length) {
        columnDefs = [{ orderable: false, targets: -1 }];
    }

    // Merge noSortCols shorthand
    if (cfg.noSortCols.length) {
        columnDefs.push({ orderable: false, targets: cfg.noSortCols });
    }

    // ── DOM layout (pure Tailwind, zero DT chrome) ──────────────────────────
    const dom =
        `<"dt-toolbar flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 border-b border-secondary-container"` +
        `<"flex items-center gap-2 flex-wrap"` +
        (cfg.searching ? "f" : "") +
        (cfg.lengthChange ? "l" : "") +
        `<"dt-extra-buttons">` +
        `>` +
        `>` +
        `t` +
        `<"dt-footer px-5 py-4 border-t border-secondary-container flex flex-col sm:flex-row sm:items-center justify-between gap-2"ip>`;

    // ── Language ─────────────────────────────────────────────────────────────
    const language = Object.assign(
        {
            search: "",
            searchPlaceholder: cfg.searchPlaceholder,
            info: "Showing _START_–_END_ of _TOTAL_",
            infoEmpty: "No records found",
            infoFiltered:
                '<span class="text-text-muted">(filtered from _MAX_)</span>',
            lengthMenu: "_MENU_ rows",
            zeroRecords: "No matching records found",
            emptyTable: "No data available",
            paginate: {
                previous:
                    '<span class="material-symbols-outlined" style="font-size:15px;line-height:1">chevron_left</span>',
                next: '<span class="material-symbols-outlined" style="font-size:15px;line-height:1">chevron_right</span>',
            },
            loadingRecords:
                '<span class="text-text-muted text-[12px]">Loading…</span>',
            processing:
                '<span class="text-text-muted text-[12px]">Processing…</span>',
        },
        cfg.language,
    );

    // ── Build DT config ──────────────────────────────────────────────────────
    const dtConfig = {
        pageLength: cfg.pageLength,
        order: cfg.order,
        columnDefs,
        searching: cfg.searching,
        lengthChange: cfg.lengthChange,
        serverSide: cfg.serverSide,
        dom,
        language,
        processing: !!cfg.ajax,

        initComplete(settings, json) {
            _applyStyles(selector);

            // Inject extra buttons
            if (cfg.extraButtons) {
                $(selector)
                    .closest(".bg-surface-white, .dt-wrapper")
                    .find(".dt-extra-buttons")
                    .html(cfg.extraButtons);
            }

            // Wire external filter dropdowns
            cfg.filters.forEach(({ selector: sel, column }) => {
                $(sel).on("change", function () {
                    table.column(column).search(this.value).draw();
                });
            });

            cfg.callbacks.initComplete?.call(this, settings, json);
        },

        drawCallback(settings) {
            _stylePagination(selector);
            cfg.callbacks.drawCallback?.call(this, settings);
        },
    };

    if (cfg.ajax) dtConfig.ajax = cfg.ajax;
    if (cfg.columns) dtConfig.columns = cfg.columns;
    if (cfg.callbacks.rowCallback)
        dtConfig.rowCallback = cfg.callbacks.rowCallback;

    // ── Init ─────────────────────────────────────────────────────────────────
    const table = $table.DataTable(dtConfig);

    return table;
};

// ── Private: apply Tailwind classes to DT-generated elements ─────────────────

// resources/js/datatable.js  (or paste in your app.js / layout <script>)

/**
 * initDataTable(selector, options)
 *
 * @param {string} selector   - CSS selector for the <table>  e.g. '#projectsTable'
 * @param {object} options    - Config object (all keys optional)
 *
 * options shape:
 * {
 *   pageLength     : number          – rows per page          (default: 15)
 *   order          : array           – DT order array         (default: [[0,'asc']])
 *   columnDefs     : array           – DT columnDefs          (default: last col non-sortable)
 *   noSortCols     : number[]        – column indexes to disable sort (shorthand)
 *   searching      : bool            (default: true)
 *   searchPlaceholder: string        (default: 'Search…')
 *   lengthChange   : bool            (default: true)
 *   filters        : [               – extra dropdown filters wired to columns
 *     { selector: '#mySelect', column: 4 }
 *   ]
 *   extraButtons   : string          – raw HTML injected into toolbar right side
 *   ajax           : string|object   – DT ajax option for server-side
 *   columns        : array           – DT columns option (required with ajax)
 *   serverSide     : bool            (default: false)
 *   language       : object          – override any DT language strings
 *   callbacks      : {
 *     initComplete : fn(settings, json)
 *     drawCallback : fn(settings)
 *     rowCallback  : fn(row, data, index)
 *   }
 * }
 *
 * @returns DataTables API instance
 */
window.initDataTable = function (selector, options = {}) {
    const $table = $(selector);
    if (!$table.length) {
        console.warn(`initDataTable: no element found for "${selector}"`);
        return null;
    }

    function _styleRows(selector) {
        const $table = $(selector);

        $table.find("tbody tr").each(function () {
            $(this)
                .addClass("hover:bg-surface-container-low/60 transition-colors")
                .removeClass("odd even");
        });

        $table.find("tbody td").addClass("px-5 py-4");

        $table
            .find("tbody td.dataTables_empty")
            .addClass("text-center text-[13px] text-text-muted py-16");
    }

    function _applyStyles(selector) {
        const $wrap = $(selector).closest(".dataTables_wrapper");

        // Search input
        $wrap
            .find(".dataTables_filter input")
            .addClass(
                "pl-3 pr-3 py-2 text-[12px] bg-surface-container-low border border-secondary-container " +
                    "rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary " +
                    "w-48 transition-all text-on-surface",
            );

        $wrap
            .find(".dataTables_filter label")
            .addClass(
                "relative flex items-center gap-2 text-[12px] text-text-muted",
            );

        // Prepend search icon into the label
        if (!$wrap.find(".dt-search-icon").length) {
            $wrap
                .find(".dataTables_filter input")
                .before(
                    '<span class="dt-search-icon material-symbols-outlined text-text-muted absolute left-2.5 pointer-events-none" style="font-size:14px">search</span>',
                );
            $wrap.find(".dataTables_filter input").addClass("!pl-8");
            $wrap.find(".dataTables_filter label").addClass("relative");
        }

        // Length select
        $wrap
            .find(".dataTables_length select")
            .addClass(
                "px-3 py-2 text-[12px] bg-surface-container-low border border-secondary-container " +
                    "rounded-xl focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary " +
                    "text-on-surface transition-all appearance-none cursor-pointer",
            );

        $wrap
            .find(".dataTables_length label")
            .addClass("flex items-center gap-2 text-[12px] text-text-muted");

        // Info
        $wrap.find(".dataTables_info").addClass("text-[12px] text-text-muted");

        // Processing overlay
        $wrap
            .find(".dataTables_processing")
            .addClass(
                "bg-surface-white border border-secondary-container rounded-xl " +
                    "text-[12px] text-text-muted shadow-lg px-4 py-3",
            );

        _stylePagination(selector);
    }

    function _stylePagination(selector) {
        const $wrap = $(selector).closest(".dataTables_wrapper");
        const $pg = $wrap.find(".dataTables_paginate");

        $pg.addClass("flex items-center gap-1");

        $pg.find(".paginate_button").each(function () {
            $(this)
                .removeClass() // wipe DT classes
                .addClass(
                    "paginate_button inline-flex items-center justify-center " +
                        "min-w-[32px] h-8 px-2.5 text-[12px] rounded-xl cursor-pointer transition-all font-medium " +
                        "text-text-muted hover:bg-primary/10 hover:text-primary select-none",
                );
        });

        // Current page
        $pg.find(".paginate_button.current, .paginate_button[data-dt-idx]")
            .filter(function () {
                return $(this).hasClass("current");
            })
            .addClass("!bg-primary !text-white hover:!bg-primary/90");

        // Disabled (prev/next at edges)
        $pg.find(".paginate_button.disabled").addClass(
            "!opacity-30 !cursor-not-allowed hover:!bg-transparent hover:!text-text-muted",
        );

        // Ellipsis spans
        $pg.find(".ellipsis").addClass("text-[12px] text-text-muted px-1");
    }
    // ── Defaults ────────────────────────────────────────────────────────────
    const cfg = Object.assign(
        {
            pageLength: 10,
            order: [[0, "asc"]],
            columnDefs: null,
            noSortCols: [],
            searching: true,
            searchPlaceholder: "Search…",
            lengthChange: true,
            filters: [],
            extraButtons: "",
            ajax: null,
            columns: null,
            serverSide: false,
            language: {},
            callbacks: {},
        },
        options,
    );

    // ── Build columnDefs ────────────────────────────────────────────────────
    let columnDefs = cfg.columnDefs ?? [];

    // Auto-disable sort on last column if nothing specified
    if (!cfg.columnDefs && !cfg.noSortCols.length) {
        columnDefs = [{ orderable: false, targets: -1 }];
    }

    // Merge noSortCols shorthand
    if (cfg.noSortCols.length) {
        columnDefs.push({ orderable: false, targets: cfg.noSortCols });
    }

    // ── DOM layout (pure Tailwind, zero DT chrome) ──────────────────────────
    const dom =
        `<"dt-toolbar flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 border-b border-secondary-container"` +
        `<"flex items-center gap-2 flex-wrap"` +
        (cfg.searching ? "f" : "") +
        (cfg.lengthChange ? "l" : "") +
        `<"dt-extra-buttons">` +
        `>` +
        `>` +
        `t` +
        `<"dt-footer px-5 py-4 border-t border-secondary-container flex flex-col sm:flex-row sm:items-center justify-between gap-2"ip>`;

    // ── Language ─────────────────────────────────────────────────────────────
    const language = Object.assign(
        {
            search: "",
            searchPlaceholder: cfg.searchPlaceholder,
            info: "Showing _START_–_END_ of _TOTAL_",
            infoEmpty: "No records found",
            infoFiltered:
                '<span class="text-text-muted">(filtered from _MAX_)</span>',
            lengthMenu: "_MENU_ rows",
            zeroRecords: "No matching records found",
            emptyTable: "No data available",
            paginate: {
                previous:
                    '<span class="material-symbols-outlined" style="font-size:15px;line-height:1">chevron_left</span>',
                next: '<span class="material-symbols-outlined" style="font-size:15px;line-height:1">chevron_right</span>',
            },
            loadingRecords:
                '<span class="text-text-muted text-[12px]">Loading…</span>',
            processing:
                '<span class="text-text-muted text-[12px]">Processing…</span>',
        },
        cfg.language,
    );

    // ── Build DT config ──────────────────────────────────────────────────────
    const dtConfig = {
        pageLength: cfg.pageLength,
        order: cfg.order,
        columnDefs,
        searching: cfg.searching,
        lengthChange: cfg.lengthChange,
        serverSide: cfg.serverSide,
        dom,
        language,
        processing: !!cfg.ajax,

        initComplete(settings, json) {
            _applyStyles(selector);

            // Inject extra buttons
            if (cfg.extraButtons) {
                $(selector)
                    .closest(".bg-surface-white, .dt-wrapper")
                    .find(".dt-extra-buttons")
                    .html(cfg.extraButtons);
            }

            // Wire external filter dropdowns
            cfg.filters.forEach(({ selector: sel, column }) => {
                $(sel).on("change", function () {
                    table.column(column).search(this.value).draw();
                });
            });

            cfg.callbacks.initComplete?.call(this, settings, json);
        },

        drawCallback(settings) {
            _styleRows(selector);
            _stylePagination(selector);
            cfg.callbacks.drawCallback?.call(this, settings);
        },
    };

    if (cfg.ajax) dtConfig.ajax = cfg.ajax;
    if (cfg.columns) dtConfig.columns = cfg.columns;
    if (cfg.callbacks.rowCallback)
        dtConfig.rowCallback = cfg.callbacks.rowCallback;

    // ── Init ─────────────────────────────────────────────────────────────────
    const table = $table.DataTable(dtConfig);

    return table;
};

window.initDataTable = initDataTable;
