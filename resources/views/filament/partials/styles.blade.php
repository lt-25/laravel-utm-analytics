<style>
    /*
     * Self-contained styles for the UTM Analytics dashboard. Scoped to .utm-dash so they
     * never leak into the host panel. No Tailwind build is required in the host app.
     */
    .utm-dash {
        --utm-text: #111827;
        --utm-text-secondary: #374151;
        --utm-text-muted: #6b7280;
        --utm-text-subtle: #9ca3af;
        --utm-border: #e5e7eb;
        --utm-input-bg: #ffffff;
        --utm-input-border: #d1d5db;
        --utm-track-bg: #f3f4f6;
        --utm-divider: #f3f4f6;
        --utm-accent: #10b981;
        --utm-accent-text: #059669;
        --utm-accent-bar: rgba(16, 185, 129, 0.85);
        --utm-danger: #f43f5e;
        --utm-modal-bg: #ffffff;

        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        color: var(--utm-text);
        font-size: 0.875rem;
    }

    .dark .utm-dash {
        --utm-text: #ffffff;
        --utm-text-secondary: #e4e4e7;
        --utm-text-muted: #a1a1aa;
        --utm-text-subtle: #71717a;
        --utm-border: rgba(255, 255, 255, 0.10);
        --utm-input-bg: #27272a;
        --utm-input-border: rgba(255, 255, 255, 0.12);
        --utm-track-bg: #27272a;
        --utm-divider: rgba(255, 255, 255, 0.06);
        --utm-accent: #10b981;
        --utm-accent-text: #34d399;
        --utm-accent-bar: rgba(16, 185, 129, 0.8);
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

    .utm-dash-tabs {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.875rem;
    }

    .utm-dash-tab {
        background: transparent;
        border: 0;
        padding: 0;
        cursor: pointer;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--utm-text-subtle);
        transition: color 150ms ease;
    }

    .utm-dash-tab:hover {
        color: var(--utm-text-secondary);
    }

    .utm-dash-tab--active {
        color: var(--utm-text);
        font-weight: 600;
    }

    .utm-dash-link {
        background: transparent;
        border: 0;
        padding: 0;
        cursor: pointer;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--utm-accent-text);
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
        gap: 0.75rem;
    }

    .utm-dash-list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .utm-dash-list-label {
        color: var(--utm-text-secondary);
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
        font-size: 0.75rem;
        font-weight: 400;
        color: var(--utm-text-subtle);
    }

    .utm-dash-track {
        margin-top: 0.375rem;
        height: 0.25rem;
        width: 100%;
        border-radius: 9999px;
        background-color: var(--utm-track-bg);
        overflow: hidden;
    }

    .utm-dash-fill {
        height: 100%;
        border-radius: 9999px;
        background-color: var(--utm-accent);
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
        background-color: rgba(0, 0, 0, 0.6);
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
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.25);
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
        padding: 0.75rem 0 0.5rem;
        border-bottom: 1px solid var(--utm-border);
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        color: var(--utm-text-subtle);
    }

    .utm-dash-table td {
        padding: 0.625rem 0;
        border-bottom: 1px solid var(--utm-divider);
        color: var(--utm-text-secondary);
    }

    .utm-dash-text-right {
        text-align: right;
    }

    /* Weekday x hour heatmap */
    .utm-heat {
        display: grid;
        grid-template-columns: 3rem repeat(24, minmax(0, 1fr));
        gap: 3px;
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
        color: var(--utm-text-muted);
    }

    .utm-heat-cell {
        height: 1.25rem;
        border-radius: 4px;
        background-color: rgba(16, 185, 129, 0.08);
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
        padding: 0.375rem 0.75rem;
        cursor: pointer;
    }

    .utm-dash-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }
</style>
