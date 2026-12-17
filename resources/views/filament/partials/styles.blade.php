<style>
    /*
     * Self-contained styles for the UTM Analytics dashboard & report pages.
     * Scoped to .utm-dash so they never leak into the host panel.
     * No Tailwind build is required in the host app.
     */
    .utm-dash {
        --utm-text: #0f172a;
        --utm-text-secondary: #334155;
        --utm-text-muted: #64748b;
        --utm-text-subtle: #94a3b8;
        --utm-border: #e2e8f0;
        --utm-input-bg: #ffffff;
        --utm-input-border: #cbd5e1;
        --utm-track-bg: #f1f5f9;
        --utm-divider: #f1f5f9;
        --utm-row-hover: rgba(16, 185, 129, 0.05);
        --utm-tab-bg: #f1f5f9;
        --utm-tab-active-bg: #ffffff;
        --utm-accent: #10b981;
        --utm-accent-end: #34d399;
        --utm-accent-text: #059669;
        --utm-accent-soft: rgba(16, 185, 129, 0.12);
        --utm-danger: #f43f5e;
        --utm-modal-bg: #ffffff;

        display: flex;
        flex-direction: column;
        gap: 0.875rem;
        color: var(--utm-text);
        font-size: 0.875rem;
        font-variant-numeric: tabular-nums;
    }

    .dark .utm-dash {
        --utm-text: #f8fafc;
        --utm-text-secondary: #e2e8f0;
        --utm-text-muted: #94a3b8;
        --utm-text-subtle: #64748b;
        --utm-border: rgba(255, 255, 255, 0.08);
        --utm-input-bg: #18181b;
        --utm-input-border: rgba(255, 255, 255, 0.12);
        --utm-track-bg: rgba(255, 255, 255, 0.06);
        --utm-divider: rgba(255, 255, 255, 0.05);
        --utm-row-hover: rgba(16, 185, 129, 0.08);
        --utm-tab-bg: rgba(255, 255, 255, 0.05);
        --utm-tab-active-bg: rgba(16, 185, 129, 0.16);
        --utm-accent: #10b981;
        --utm-accent-end: #34d399;
        --utm-accent-text: #34d399;
        --utm-accent-soft: rgba(16, 185, 129, 0.15);
        --utm-danger: #fb7185;
        --utm-modal-bg: #18181b;
    }

    .utm-dash-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .utm-dash-head-actions {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
    }

    .utm-dash-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        max-width: 16rem;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        background-color: var(--utm-accent-soft);
        border: 1px solid transparent;
        border-radius: 9999px;
        color: var(--utm-accent-text);
        cursor: pointer;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.25rem 0.65rem;
        transition: border-color 150ms ease, background-color 150ms ease;
    }

    .utm-dash-chip:hover {
        border-color: var(--utm-accent);
    }

    .utm-dash-filter-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.35rem;
        height: 1.35rem;
        margin-right: 0.35rem;
        padding: 0;
        border: 0;
        border-radius: 0.375rem;
        background: transparent;
        color: var(--utm-accent-text);
        cursor: pointer;
        opacity: 0;
        pointer-events: none;
        vertical-align: middle;
        transition: opacity 120ms ease, background-color 120ms ease;
    }

    .utm-dash-filter-btn svg {
        width: 0.95rem;
        height: 0.95rem;
    }

    .utm-dash-filter-btn--visible,
    .utm-dash-list-item--filterable:hover .utm-dash-filter-btn,
    .utm-dash-list-item--active .utm-dash-filter-btn,
    .utm-dash-filter-btn:focus-visible {
        opacity: 1;
        pointer-events: auto;
    }

    .utm-dash-filter-btn:hover,
    .utm-dash-filter-btn:focus-visible {
        background-color: var(--utm-accent-soft);
        outline: none;
    }

    .utm-dash-list-item--active {
        background-color: var(--utm-row-hover);
        box-shadow: inset 2px 0 0 var(--utm-accent);
    }

    .utm-dash-table-row--active td {
        background-color: var(--utm-row-hover);
    }

    /* Always show filter controls on touch devices (no reliable hover). */
    @media (hover: none) {
        .utm-dash-filter-btn {
            opacity: 0.85;
            pointer-events: auto;
        }
    }

    .utm-dash-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.25rem;
        padding: 0.2rem;
        border-radius: 0.5rem;
        background-color: var(--utm-tab-bg);
    }

    .utm-dash-tab {
        background: transparent;
        border: 0;
        border-radius: 0.375rem;
        padding: 0.3rem 0.65rem;
        cursor: pointer;
        font-size: 0.8125rem;
        font-weight: 500;
        color: var(--utm-text-muted);
        transition: color 150ms ease, background-color 150ms ease, box-shadow 150ms ease;
    }

    .utm-dash-tab:hover {
        color: var(--utm-text);
    }

    .utm-dash-tab--active {
        background-color: var(--utm-tab-active-bg);
        color: var(--utm-accent-text);
        font-weight: 600;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
    }

    .utm-dash-link {
        background: transparent;
        border: 0;
        padding: 0;
        cursor: pointer;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--utm-accent-text);
        text-decoration: none;
    }

    .utm-dash-link:hover {
        text-decoration: underline;
    }

    .utm-dash-muted {
        font-size: 0.75rem;
        color: var(--utm-text-muted);
    }

    .utm-dash-list {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .utm-dash-list-item {
        padding: 0.375rem 0.5rem;
        margin: 0 -0.5rem;
        border-radius: 0.5rem;
        transition: background-color 150ms ease;
    }

    .utm-dash-list-item:hover {
        background-color: var(--utm-row-hover);
    }

    .utm-dash-list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .utm-dash-list-label {
        color: var(--utm-text-secondary);
        font-weight: 500;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        min-width: 0;
    }

    .utm-dash-list-value {
        font-weight: 600;
        color: var(--utm-text);
        white-space: nowrap;
    }

    .utm-dash-list-pct {
        margin-left: 0.375rem;
        padding: 0.1rem 0.375rem;
        border-radius: 9999px;
        background-color: var(--utm-accent-soft);
        font-size: 0.6875rem;
        font-weight: 600;
        color: var(--utm-accent-text);
    }

    .utm-dash-track {
        margin-top: 0.4rem;
        height: 0.3125rem;
        width: 100%;
        border-radius: 9999px;
        background-color: var(--utm-track-bg);
        overflow: hidden;
    }

    .utm-dash-fill {
        height: 100%;
        border-radius: 9999px;
        background: linear-gradient(90deg, var(--utm-accent), var(--utm-accent-end));
        transition: width 250ms ease;
    }

    .utm-dash-empty {
        padding: 2rem 0;
        margin: 0;
        text-align: center;
        color: var(--utm-text-subtle);
    }

    .utm-dash-input {
        background-color: var(--utm-input-bg);
        border: 1px solid var(--utm-input-border);
        border-radius: 0.5rem;
        color: var(--utm-text);
        font-size: 0.875rem;
        line-height: 1.25rem;
        padding: 0.5rem 0.75rem;
        width: 100%;
        outline: none;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .utm-dash-input:focus {
        border-color: var(--utm-accent);
        box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
    }

    .utm-dash-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 50;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(0, 0, 0, 0.65);
        backdrop-filter: blur(2px);
        padding: 1rem;
    }

    .utm-dash-modal {
        width: 100%;
        max-width: 48rem;
        max-height: 85vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background-color: var(--utm-modal-bg);
        border: 1px solid var(--utm-border);
        border-radius: 0.75rem;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
    }

    .utm-dash-modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--utm-border);
    }

    .utm-dash-modal-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
        color: var(--utm-text);
    }

    .utm-dash-modal-search {
        padding: 0.75rem 1.25rem;
        border-bottom: 1px solid var(--utm-border);
    }

    .utm-dash-modal-body {
        overflow-y: auto;
        padding: 0.5rem 1.25rem 1.25rem;
    }

    .utm-dash-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
        font-size: 0.875rem;
    }

    .utm-dash-table th {
        padding: 0.75rem 0.5rem 0.5rem;
        border-bottom: 1px solid var(--utm-border);
        font-size: 0.6875rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--utm-text-subtle);
    }

    .utm-dash-table td {
        padding: 0.65rem 0.5rem;
        border-bottom: 1px solid var(--utm-divider);
        color: var(--utm-text-secondary);
    }

    .utm-dash-table tbody tr:hover td {
        background-color: var(--utm-row-hover);
    }

    .utm-dash-text-right {
        text-align: right;
    }

    /* Weekday x hour heatmap */
    .utm-heat {
        display: grid;
        grid-template-columns: 3rem repeat(24, minmax(0, 1fr));
        gap: 4px;
        min-width: 42rem;
        font-size: 0.6875rem;
        color: var(--utm-text-subtle);
    }

    .utm-heat-hour {
        text-align: center;
        padding-bottom: 0.25rem;
    }

    .utm-heat-day {
        display: flex;
        align-items: center;
        font-weight: 500;
        color: var(--utm-text-muted);
    }

    .utm-heat-cell {
        height: 1.35rem;
        border-radius: 5px;
        background-color: rgba(16, 185, 129, 0.08);
        transition: transform 120ms ease;
    }

    .utm-heat-cell:hover {
        transform: scale(1.12);
    }

    .utm-heat-wrap {
        overflow-x: auto;
    }

    /* Full-table report pages */
    .utm-dash-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    .utm-dash-filters {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }

    .utm-dash-select {
        background-color: var(--utm-input-bg);
        border: 1px solid var(--utm-input-border);
        border-radius: 0.5rem;
        color: var(--utm-text);
        font-size: 0.875rem;
        line-height: 1.25rem;
        padding: 0.45rem 0.75rem;
        outline: none;
    }

    .utm-dash-search {
        width: 14rem;
    }

    .utm-dash-table-wrap {
        overflow-x: auto;
    }

    .utm-dash-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.75rem;
        color: var(--utm-text-muted);
        word-break: break-all;
    }

    .utm-dash-pager {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-top: 1rem;
        padding-top: 0.75rem;
        border-top: 1px solid var(--utm-border);
    }

    .utm-dash-pager-btns {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .utm-dash-btn {
        background-color: var(--utm-input-bg);
        border: 1px solid var(--utm-input-border);
        border-radius: 0.5rem;
        color: var(--utm-text);
        font-size: 0.75rem;
        font-weight: 500;
        padding: 0.4rem 0.8rem;
        cursor: pointer;
        transition: border-color 150ms ease, background-color 150ms ease;
    }

    .utm-dash-btn:hover:not(:disabled) {
        border-color: var(--utm-accent);
    }

    .utm-dash-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
</style>
