@extends('admin_panel.layout.app')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    .vendor-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 45px;
    }

    /* ── Compact ERP Header Bar ──────────────────────────────── */
    .vendor-header {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #4f46e5;
        padding: 13px 20px;
        border-radius: 12px;
        margin-bottom: 14px;
        box-shadow: 0 1px 6px rgba(15, 23, 42, 0.03);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .vendor-title-group {
        display: flex;
        align-items: center;
        gap: 11px;
    }
    .vendor-title-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        box-shadow: 0 3px 8px rgba(79, 70, 229, 0.25);
        flex-shrink: 0;
    }
    .vendor-title {
        font-weight: 800;
        font-size: 1.15rem;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.015em;
        line-height: 1.2;
    }
    .vendor-sub-inline {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 1px;
    }

    /* Action Buttons Hub */
    .vendor-action-hub {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: center;
    }
    .btn-vendor-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #ffffff !important;
        border: none;
        height: 36px;
        padding: 0 16px;
        font-size: 0.83rem;
        font-weight: 600;
        border-radius: 8px;
        box-shadow: 0 3px 10px rgba(79, 70, 229, 0.26);
        transition: all 0.15s cubic-bezier(0.16, 1, 0.3, 1);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        text-decoration: none !important;
    }
    .btn-vendor-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(79, 70, 229, 0.36);
    }
    .btn-vendor-primary:active { transform: scale(0.96); }
    .btn-vendor-sub {
        background: #ffffff;
        color: #334155 !important;
        border: 1px solid #cbd5e1;
        height: 36px;
        padding: 0 13px;
        font-size: 0.82rem;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none !important;
    }
    .btn-vendor-sub:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a !important;
        transform: translateY(-1px);
    }

    /* ── Compact KPI Stat Strip ──────────────────────────────── */
    .vendor-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 14px;
    }
    .vendor-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 12px 15px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.02);
        display: flex;
        align-items: center;
        gap: 12px;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        position: relative;
        overflow: hidden;
    }
    .vendor-stat-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 2.5px;
    }
    .vendor-stat-card.accent-primary::before { background: linear-gradient(90deg, #4f46e5, #818cf8); }
    .vendor-stat-card.accent-success::before { background: linear-gradient(90deg, #059669, #34d399); }
    .vendor-stat-card.accent-info::before    { background: linear-gradient(90deg, #0284c7, #38bdf8); }
    .vendor-stat-card.accent-warning::before { background: linear-gradient(90deg, #d97706, #fbbf24); }
    .vendor-stat-card:hover {
        transform: translateY(-1px);
        border-color: #cbd5e1;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
    }
    .vendor-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .vendor-stat-icon.primary { background: #eef2ff; color: #4f46e5; }
    .vendor-stat-icon.success { background: #ecfdf5; color: #059669; }
    .vendor-stat-icon.info    { background: #e0f2fe; color: #0284c7; }
    .vendor-stat-icon.warning { background: #fef3c7; color: #d97706; }
    .vendor-stat-val {
        font-weight: 800;
        font-size: 1.15rem;
        color: #0f172a;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .vendor-stat-lbl {
        font-size: 0.74rem;
        color: #64748b;
        font-weight: 600;
    }

    /* ── Live AJAX Filter Bar ────────────────────────────────── */
    .vendor-filter-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 11px 14px;
        margin-bottom: 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.025);
    }
    .v-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 9px;
    }
    .v-filter-search {
        flex: 1 1 240px;
        position: relative;
    }
    .v-filter-search .v-search-ico {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }
    .v-filter-search .v-search-spinner {
        position: absolute;
        right: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #4f46e5;
        font-size: 13px;
        display: none;
    }
    .v-filter-select {
        flex: 0 1 155px;
        min-width: 132px;
    }
    .v-ctrl {
        height: 36px !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 0.83rem !important;
        color: #1e293b !important;
        background-color: #ffffff !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .v-ctrl:focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
        outline: none;
    }
    .v-reset-btn {
        height: 36px;
        width: 36px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }
    .v-reset-btn:hover {
        background: #eef2ff;
        border-color: #a5b4fc;
        color: #4f46e5;
    }

    /* ── Unified ERP Table Card (No Redundant Headers) ───────── */
    .vendor-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.035);
        overflow: hidden;
    }
    .vendor-table-wrap {
        padding: 12px 16px 14px 16px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        transition: opacity 0.15s ease;
    }
    .vendor-table-wrap.is-loading {
        opacity: 0.55;
        pointer-events: none;
    }

    /* Unified Top Toolbar Row inside DataTable (10/15 entries + Showing X records) */
    .v-dt-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 10px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
    }
    .vendor-table-wrap .dataTables_wrapper .dataTables_length {
        margin: 0 !important;
    }
    .vendor-table-wrap .dataTables_wrapper .dataTables_length label {
        margin: 0 !important;
        font-size: 0.82rem;
        color: #475569;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    /* Fix overlap between "10"/"15" text and native select chevron */
    .vendor-table-wrap .dataTables_wrapper .dataTables_length select {
        min-width: 72px !important;
        width: auto !important;
        height: 32px !important;
        line-height: 1.2 !important;
        padding: 3px 26px 3px 10px !important;
        border-radius: 7px !important;
        border: 1px solid #cbd5e1 !important;
        background-color: #f8fafc !important;
        color: #0f172a !important;
        font-weight: 600 !important;
        font-size: 0.82rem !important;
        margin: 0 !important;
        cursor: pointer;
    }
    .vendor-count-pill {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .v-dt-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }
    .vendor-table-wrap .dataTables_wrapper .dataTables_info {
        font-size: 0.8rem;
        color: #64748b;
        padding-top: 0 !important;
    }
    .vendor-table-wrap .dataTables_wrapper .dataTables_paginate .pagination {
        margin: 0 !important;
    }
    .vendor-table-wrap .page-item.active .page-link {
        background-color: #4f46e5;
        border-color: #4f46e5;
        color: #fff;
    }
    .vendor-table-wrap .page-link {
        color: #334155;
        border-radius: 6px;
        margin: 0 2px;
        font-size: 0.8rem;
        padding: 5px 10px;
    }

    /* Crisp Single-Line ERP Table */
    .datanew {
        width: 100% !important;
        margin-bottom: 0 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }
    .datanew thead th {
        background: #f8fafc !important;
        color: #475569 !important;
        font-size: 0.72rem !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-top: 1px solid #e2e8f0 !important;
        border-bottom: 1.5px solid #e2e8f0 !important;
        padding: 10px 12px !important;
        white-space: nowrap;
        vertical-align: middle !important;
    }
    .datanew thead th:first-child { border-top-left-radius: 8px; }
    .datanew thead th:last-child  { border-top-right-radius: 8px; }
    .datanew tbody td {
        padding: 9px 12px !important;
        vertical-align: middle !important;
        font-size: 0.84rem;
        border-bottom: 1px solid #f1f5f9 !important;
        color: #1e293b;
        white-space: nowrap;
        transition: background-color 0.16s ease;
    }
    .datanew tbody tr.vendor-clickable-row {
        cursor: pointer;
    }
    .datanew tbody tr:hover td {
        background-color: #f8fafc;
    }
    .datanew tbody tr.vendor-row-pulse td {
        animation: rowFlash 0.85s ease;
    }
    @keyframes rowFlash {
        0%   { background-color: #e0e7ff; }
        50%  { background-color: #eef2ff; }
        100% { background-color: transparent; }
    }

    .vendor-identity-inline {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        max-width: 280px;
    }
    .vendor-avatar-sm {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        color: #4338ca;
        font-weight: 800;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid #c7d2fe;
    }
    .vendor-name-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.85rem;
    }
    .v-phone-inline, .v-city-inline {
        font-size: 0.83rem;
        color: #334155;
        font-weight: 500;
    }

    .v-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 0.69rem;
        font-weight: 600;
        line-height: 1.35;
        white-space: nowrap;
    }
    .v-pill-both   { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
    .v-pill-vendor { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }
    .v-pill-prov   { background: #f5f3ff; color: #5b21b6; border: 1px solid #ddd6fe; font-size: 0.74rem; padding: 2px 8px; }

    /* ── Action Buttons + Click Animations ───────────────────── */
    .vendor-row-actions {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        justify-content: flex-end;
    }
    .vendor-row-actions .btn-action {
        width: 30px;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 7px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 0.8rem;
        transition: all 0.14s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none !important;
        cursor: pointer;
    }
    .vendor-row-actions .btn-action:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }
    .vendor-row-actions .btn-action:active,
    .vendor-mcard-actions .edit-btn:active {
        transform: scale(0.9) !important;
    }
    .vendor-row-actions .btn-action.btn-view:hover {
        background: #eff6ff;
        color: #2563eb;
        border-color: #bfdbfe;
    }
    .vendor-row-actions .btn-action.btn-ledger:hover {
        background: #eef2ff;
        color: #4f46e5;
        border-color: #c7d2fe;
    }
    .vendor-row-actions .btn-action.btn-edit:hover {
        background: #ecfdf5;
        color: #059669;
        border-color: #6ee7b7;
    }
    .vendor-row-actions .btn-action.btn-delete:hover {
        background: #fef2f2;
        color: #dc2626;
        border-color: #fca5a5;
    }

    .btn-edit.is-clicked {
        background: #10b981 !important;
        color: #ffffff !important;
        border-color: #059669 !important;
        animation: editBtnRipple 0.55s ease-out;
    }
    @keyframes editBtnRipple {
        0%   { transform: scale(0.88); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.55); }
        60%  { transform: scale(1.06); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { transform: scale(1);    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* ── Modals (Add/Edit + Details View) ────────────────────── */
    #vendorModal .modal-dialog,
    #vendorDetailsModal .modal-dialog {
        transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.18s ease !important;
        transform: translateY(18px) scale(0.97);
    }
    #vendorModal.show .modal-dialog,
    #vendorDetailsModal.show .modal-dialog {
        transform: translateY(0) scale(1);
    }
    .v-modal-content {
        border: none;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
    }
    .v-modal-header {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        padding: 15px 22px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .v-modal-header-dark {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        padding: 16px 22px;
        border-bottom: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #ffffff;
    }
    .v-modal-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .v-modal-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: #eef2ff;
        color: #4f46e5;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
    }
    .v-sync-badge {
        display: none;
        align-items: center;
        gap: 5px;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 999px;
        background: #eef2ff;
        color: #4338ca;
        border: 1px solid #c7d2fe;
        margin-left: 8px;
    }
    .v-sync-badge.is-syncing { display: inline-flex; }
    .v-sync-badge.is-synced {
        display: inline-flex;
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }

    /* Details Modal Grid */
    .v-detail-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 14px;
        height: 100%;
    }
    .v-detail-lbl {
        font-size: 0.69rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 3px;
    }
    .v-detail-val {
        font-size: 0.88rem;
        font-weight: 600;
        color: #0f172a;
        word-break: break-word;
    }

    /* Form Grid inside Add/Edit Modal */
    .v-modal-body {
        padding: 18px 22px 20px 22px;
        max-height: 78vh;
        overflow-y: auto;
        background: #ffffff;
    }
    .modal-section-title {
        font-size: 0.73rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #475569;
        margin: 4px 0 11px 0;
        padding-bottom: 6px;
        border-bottom: 1px dashed #e2e8f0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .v-section-num {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        background: #eef2ff;
        color: #4f46e5;
        font-size: 0.7rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .v-form-row {
        margin-left: -8px;
        margin-right: -8px;
        margin-bottom: 12px;
    }
    .v-form-row > [class*="col-"] {
        padding-left: 8px;
        padding-right: 8px;
        margin-bottom: 6px;
    }
    .v-label {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.79rem;
        margin-bottom: 4px;
        display: block;
    }
    .v-input {
        height: 39px !important;
        border-radius: 8px !important;
        border: 1.5px solid #cbd5e1 !important;
        padding: 6px 11px !important;
        font-size: 0.86rem !important;
        color: #0f172a !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .v-input:focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
    }
    .v-textarea {
        border-radius: 8px !important;
        border: 1.5px solid #cbd5e1 !important;
        padding: 8px 11px !important;
        font-size: 0.86rem !important;
        color: #0f172a !important;
    }
    .v-textarea:focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
    }
    .v-input-group .v-input {
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }
    .v-quick-btn {
        height: 39px;
        border-top-right-radius: 8px !important;
        border-bottom-right-radius: 8px !important;
        border: 1.5px solid #cbd5e1;
        border-left: none;
        padding: 0 11px;
        background: #f8fafc;
        color: #4f46e5;
        transition: all 0.15s ease;
    }
    .v-quick-btn:hover {
        background: #4f46e5;
        color: #ffffff;
        border-color: #4f46e5;
    }
    .v-modal-footer {
        background: #f8fafc;
        padding: 13px 22px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    /* Mobile Cards View (< 768px) */
    .mobile-vendor-cards {
        display: none;
        padding: 12px;
        flex-direction: column;
        gap: 10px;
    }
    .vendor-mcard {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 14px;
        box-shadow: 0 1px 6px rgba(15, 23, 42, 0.03);
        cursor: pointer;
    }
    .vendor-mcard.vendor-row-pulse {
        animation: rowFlash 0.85s ease;
    }
    .vendor-mcard-hdr {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 8px;
    }
    .vendor-mcard-title {
        font-weight: 700;
        font-size: 0.94rem;
        color: #0f172a;
    }
    .vendor-mcard-details {
        display: flex;
        flex-direction: column;
        gap: 4px;
        font-size: 0.82rem;
        color: #475569;
        padding: 6px 0;
    }
    .vendor-mcard-actions {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 8px;
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px dashed #e2e8f0;
    }

    @media (max-width: 991px) {
        .vendor-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .v-filter-select {
            flex: 1 1 150px;
        }
    }
    @media (max-width: 768px) {
        .vendor-header {
            padding: 14px;
        }
        .vendor-action-hub {
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }
        .btn-vendor-primary, .btn-vendor-sub {
            width: 100%;
            justify-content: center;
            height: 38px;
            font-size: 0.8rem;
        }
        .vendor-table-wrap {
            display: none !important;
        }
        .mobile-vendor-cards {
            display: flex;
        }
    }
</style>

<div class="vendor-page container-fluid px-3 px-md-4 pt-3">

    {{-- Compact Header Row --}}
    <div class="vendor-header">
        <div class="vendor-title-group">
            <span class="vendor-title-icon"><i class="fas fa-truck"></i></span>
            <div>
                <h4 class="vendor-title">Vendor Management</h4>
                <div class="vendor-sub-inline">Suppliers, provinces &amp; locations, balances and ledgers</div>
            </div>
        </div>
        <div class="vendor-action-hub">
            @can('vendors.create')
                <button type="button" class="btn-vendor-primary" id="btnAddVendor">
                    <i class="fas fa-plus"></i> Add Vendor
                </button>
            @endcan
            <a href="{{ url('vendors-ledger') }}" class="btn-vendor-sub" title="View Combined Ledger">
                <i class="fas fa-book text-primary"></i> Ledgers
            </a>
        </div>
    </div>

    {{-- Stats Row --}}
    <div class="vendor-stats-grid">
        <div class="vendor-stat-card accent-primary">
            <div class="vendor-stat-icon primary"><i class="fas fa-store"></i></div>
            <div>
                <div class="vendor-stat-val">{{ $stats['total_vendors'] ?? count($vendors) }}</div>
                <div class="vendor-stat-lbl">Total Suppliers</div>
            </div>
        </div>
        <div class="vendor-stat-card accent-success">
            <div class="vendor-stat-icon success"><i class="fas fa-wallet"></i></div>
            <div>
                <div class="vendor-stat-val">Rs. {{ number_format($stats['total_opening_balance'] ?? 0, 0) }}</div>
                <div class="vendor-stat-lbl">Opening Balances</div>
            </div>
        </div>
        <div class="vendor-stat-card accent-info">
            <div class="vendor-stat-icon info"><i class="fas fa-sync-alt"></i></div>
            <div>
                <div class="vendor-stat-val">{{ $stats['both_parties'] ?? 0 }}</div>
                <div class="vendor-stat-lbl">Dual-Role (Both)</div>
            </div>
        </div>
        <div class="vendor-stat-card accent-warning">
            <div class="vendor-stat-icon warning"><i class="fas fa-map-marked-alt"></i></div>
            <div>
                <div class="vendor-stat-val">{{ $stats['total_cities'] ?? 0 }}</div>
                <div class="vendor-stat-lbl">Cities Covered</div>
            </div>
        </div>
    </div>

    {{-- Live AJAX Search & Filter Bar --}}
    <div class="vendor-filter-bar">
        <form method="GET" action="{{ route('vendors.index') }}" id="vendorFilterForm" class="v-filter-form" onsubmit="return false;">
            <div class="v-filter-search">
                <i class="fas fa-search v-search-ico"></i>
                <input type="text" name="search" id="vend_search_input" class="form-control v-ctrl"
                    placeholder="Type to live search name, phone, province, city, NTN..."
                    value="{{ request('search') }}"
                    autocomplete="off"
                    style="padding-left: 34px !important; padding-right: 32px !important;">
                <i class="fas fa-spinner fa-spin v-search-spinner" id="vendSearchSpinner"></i>
            </div>

            <div class="v-filter-select">
                <select name="party_type" id="vend_filter_party_type" class="form-control v-ctrl">
                    <option value="">All Roles</option>
                    <option value="vendor" {{ request('party_type') == 'vendor' ? 'selected' : '' }}>Vendor Only</option>
                    <option value="both" {{ request('party_type') == 'both' ? 'selected' : '' }}>Both (Cust &amp; Vend)</option>
                </select>
            </div>

            <div class="v-filter-select">
                <select name="province" id="vend_filter_province" class="form-control v-ctrl">
                    <option value="">All Provinces</option>
                    @foreach(($provinces ?? app(\App\Services\LocationService::class)->getProvinces()) as $p)
                        <option value="{{ $p }}" {{ strcasecmp((string) request('province'), (string) $p) === 0 ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>

            <div class="v-filter-select">
                <select name="city" id="vend_filter_city" class="form-control v-ctrl">
                    <option value="">All Cities</option>
                    @foreach(app(\App\Services\LocationService::class)->getCities(request('province')) as $c)
                        <option value="{{ $c }}" {{ request('city') == $c ? 'selected' : '' }}>{{ $c }}</option>
                    @endforeach
                </select>
            </div>

            <div class="v-filter-select">
                <select name="area" id="vend_filter_area" class="form-control v-ctrl">
                    <option value="">All Areas</option>
                    @foreach(app(\App\Services\LocationService::class)->getAreas(request('city')) as $a)
                        <option value="{{ $a }}" {{ request('area') == $a ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>

            <button type="button" id="btnResetVendorFilters" class="v-reset-btn" title="Reset All Filters">
                <i class="fas fa-undo"></i>
            </button>
        </form>
    </div>

    {{-- Main Content Card (Clean Single-Line ERP Table, No Extra Directory Header) --}}
    <div class="vendor-card">
        @if (session()->has('success'))
            <div class="alert alert-success d-flex align-items-center mx-3 mt-3 mb-0" style="border-radius: 9px; gap: 8px;">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="alert alert-danger mx-3 mt-3 mb-0" style="border-radius: 9px;">
                <i class="fas fa-exclamation-triangle mr-1"></i> {{ $errors->first() }}
            </div>
        @endif

        {{-- Desktop Table View --}}
        <div class="vendor-table-wrap" id="vendorTableWrap">
            {{-- Fallback count bar when 0 rows (hidden once DataTables injects v-dt-count) --}}
            <div class="d-flex align-items-center justify-content-end mb-2" id="vendorEmptyCountBar" style="{{ count($vendors) > 0 ? 'display:none !important;' : '' }}">
                <span class="vendor-count-pill">Showing <strong id="vendorTotalCountFallback">{{ count($vendors) }}</strong> records</span>
            </div>

            <table class="table table-hover datanew" id="vendorsTable">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 46px;">#</th>
                        <th class="text-left">Vendor Name</th>
                        <th class="text-left">Phone</th>
                        <th class="text-left">Province</th>
                        <th class="text-left">City</th>
                        <th class="text-right">Opening Balance</th>
                        <th class="text-right pr-3" style="width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="vendorsTableBody">
                    @include('admin_panel.vendors.partials.table_rows', ['vendors' => $vendors])
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards View (< 768px) --}}
        <div class="mobile-vendor-cards" id="vendorsMobileCards">
            @include('admin_panel.vendors.partials.mobile_cards', ['vendors' => $vendors])
        </div>
    </div>

</div>

{{-- Vendor Full Details Modal (Click any row / View button) --}}
<div class="modal fade" id="vendorDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content v-modal-content">
            <div class="v-modal-header-dark">
                <div class="v-modal-title-wrap">
                    <span class="v-modal-icon" style="background: rgba(99, 102, 241, 0.25); color: #a5b4fc;">
                        <i class="fas fa-building"></i>
                    </span>
                    <div>
                        <div class="d-flex align-items-center" style="gap: 8px;">
                            <h5 class="modal-title font-weight-bold text-white mb-0" id="detVendorName" style="font-size: 1.05rem;">Vendor Details</h5>
                            <span class="badge" id="detVendorRoleBadge" style="background: rgba(255,255,255,0.16); color: #e2e8f0; font-size: 0.7rem;">Vendor</span>
                        </div>
                        <small style="color: #94a3b8; font-size: 0.76rem;" id="detVendorLocationSub">Complete ERP Supplier Profile</small>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="opacity: 0.8; text-shadow: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="v-modal-body" style="background: #ffffff;">
                <div class="row v-form-row">
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">Phone / Mobile</div>
                            <div class="v-detail-val" id="detVendorPhone">—</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">Email Address</div>
                            <div class="v-detail-val" id="detVendorEmail">—</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">Opening Balance</div>
                            <div class="v-detail-val text-success" id="detVendorBalance">Rs. 0.00</div>
                        </div>
                    </div>
                </div>

                <div class="row v-form-row">
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">CNIC Number</div>
                            <div class="v-detail-val" id="detVendorCnic">—</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">NTN Number</div>
                            <div class="v-detail-val" id="detVendorNtn">—</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">STRN Number</div>
                            <div class="v-detail-val" id="detVendorStrn">—</div>
                        </div>
                    </div>
                </div>

                <div class="row v-form-row">
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">Province</div>
                            <div class="v-detail-val" id="detVendorProvince">—</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">City</div>
                            <div class="v-detail-val" id="detVendorCity">—</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">Area / Town</div>
                            <div class="v-detail-val" id="detVendorArea">—</div>
                        </div>
                    </div>
                </div>

                <div class="row v-form-row mb-0">
                    <div class="col-12">
                        <div class="v-detail-card">
                            <div class="v-detail-lbl">Full Street Address</div>
                            <div class="v-detail-val" id="detVendorAddress">—</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="v-modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal" data-bs-dismiss="modal" style="border-radius: 8px; height: 36px;">
                    Close
                </button>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="#" id="detVendorLedgerBtn" class="btn btn-outline-primary btn-sm px-3 font-weight-bold" style="border-radius: 8px; height: 36px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-book-open"></i> Journal Ledger
                    </a>
                    @can('vendors.edit')
                        <button type="button" id="detVendorEditBtn" class="btn btn-primary btn-sm px-3 font-weight-bold" style="border-radius: 8px; height: 36px; background: #4f46e5; border-color: #4f46e5;">
                            <i class="fas fa-edit mr-1"></i> Edit Vendor
                        </button>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Add/Edit Vendor Modal (Instant Open + Inline AJAX Validation) --}}
<div class="modal fade" id="vendorModal" tabindex="-1" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content v-modal-content">
            <form action="{{ route('vendors.store.ajax', [], false) }}" method="POST" id="vendorForm" novalidate>
                @csrf
                <input type="hidden" id="vendor_id" name="id">

                <div class="v-modal-header">
                    <div class="v-modal-title-wrap">
                        <span class="v-modal-icon" id="modalTitleIcon"><i class="fas fa-truck"></i></span>
                        <div>
                            <div class="d-flex align-items-center">
                                <h5 class="modal-title font-weight-bold text-dark mb-0" id="modalTitle" style="font-size: 1.02rem;">New Vendor</h5>
                                <span class="v-sync-badge" id="modalSyncBadge">
                                    <i class="fas fa-sync-alt fa-spin" id="modalSyncIcon"></i>
                                    <span id="modalSyncText">Syncing...</span>
                                </span>
                            </div>
                            <small class="text-muted" id="modalSubtitle" style="font-size: 0.75rem;">Enter supplier profile, tax details, and opening balance</small>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.4rem; opacity: 0.65;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="v-modal-body">
                    <div class="alert alert-danger d-none py-2 px-3 mb-3 small" id="vendorFormAlert" role="alert" style="border-radius: 8px;">
                        <i class="fas fa-exclamation-circle mr-1"></i> <span id="vendorFormAlertMsg"></span>
                    </div>

                    {{-- Section 1: Business Profile --}}
                    <div class="modal-section-title">
                        <span class="v-section-num">1</span> Business Profile &amp; Role
                    </div>
                    <div class="row v-form-row">
                        <div class="col-md-5">
                            <label for="vname" class="v-label">
                                Vendor / Business Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control v-input" name="name" id="vname" placeholder="Enter vendor name..." required />
                            <div class="invalid-feedback text-danger small mt-1" id="err_name"></div>
                        </div>
                        <div class="col-md-3">
                            <label for="vparty_type" class="v-label">
                                Role / Category <span class="text-danger">*</span>
                            </label>
                            <select class="form-control v-input" name="party_type" id="vparty_type">
                                <option value="vendor" selected>Vendor Only</option>
                                <option value="both">Both (Cust &amp; Vend)</option>
                            </select>
                            <div class="invalid-feedback text-danger small mt-1" id="err_party_type"></div>
                        </div>
                        <div class="col-md-4">
                            <label for="vphone" class="v-label">Phone / Mobile</label>
                            <input type="text" class="form-control v-input" name="phone" id="vphone" placeholder="e.g. 0300-1234567" />
                            <div class="invalid-feedback text-danger small mt-1" id="err_phone"></div>
                        </div>
                    </div>

                    <div class="row v-form-row">
                        <div class="col-md-6">
                            <label for="vemail" class="v-label">Email Address</label>
                            <input type="email" class="form-control v-input" name="email" id="vemail" placeholder="vendor@example.com" />
                            <div class="invalid-feedback text-danger small mt-1" id="err_email"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="vcnic" class="v-label">CNIC Number</label>
                            <input type="text" class="form-control v-input" name="cnic" id="vcnic" placeholder="e.g. 35201-1234567-1" />
                            <div class="invalid-feedback text-danger small mt-1" id="err_cnic"></div>
                        </div>
                    </div>

                    {{-- Section 2: Tax Registration --}}
                    <div class="modal-section-title mt-2">
                        <span class="v-section-num">2</span> Tax &amp; Legal Identifiers
                    </div>
                    <div class="row v-form-row">
                        <div class="col-md-6">
                            <label for="vntn" class="v-label">NTN Number</label>
                            <input type="text" class="form-control v-input" name="ntn_number" id="vntn" placeholder="NTN (e.g. 1234567-8)" />
                            <div class="invalid-feedback text-danger small mt-1" id="err_ntn_number"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="vstrn" class="v-label">STRN Number</label>
                            <input type="text" class="form-control v-input" name="strn_number" id="vstrn" placeholder="Sales Tax Registration Number" />
                            <div class="invalid-feedback text-danger small mt-1" id="err_strn_number"></div>
                        </div>
                    </div>

                    {{-- Section 3: Geographic Details --}}
                    <div class="modal-section-title mt-2">
                        <span class="v-section-num">3</span> Location &amp; Physical Address
                    </div>
                    <div class="row v-form-row">
                        <div class="col-md-4">
                            <label for="vprovince" class="v-label">Province</label>
                            <div class="input-group v-input-group">
                                <select class="form-control v-input" name="province" id="vprovince">
                                    <option value="">-- Select Province --</option>
                                    @foreach(($provinces ?? app(\App\Services\LocationService::class)->getProvinces()) as $p)
                                        <option value="{{ $p }}">{{ $p }}</option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn v-quick-btn btn-quick-add-province" title="Add New Province">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="invalid-feedback text-danger small mt-1" id="err_province"></div>
                        </div>
                        <div class="col-md-4">
                            <label for="vcity" class="v-label">City</label>
                            <div class="input-group v-input-group">
                                <select class="form-control v-input" name="city" id="vcity">
                                    <option value="">-- Select City --</option>
                                    @foreach(app(\App\Services\LocationService::class)->getCities() as $c)
                                        <option value="{{ $c }}">{{ $c }}</option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn v-quick-btn btn-quick-add-city" title="Add New City">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="invalid-feedback text-danger small mt-1" id="err_city"></div>
                        </div>
                        <div class="col-md-4">
                            <label for="varea" class="v-label">Area / Town</label>
                            <div class="input-group v-input-group">
                                <select class="form-control v-input" name="area" id="varea">
                                    <option value="">-- Select Area --</option>
                                    @foreach(app(\App\Services\LocationService::class)->getAreas() as $a)
                                        <option value="{{ $a }}">{{ $a }}</option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn v-quick-btn btn-quick-add-area" title="Add New Area">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="invalid-feedback text-danger small mt-1" id="err_area"></div>
                        </div>
                    </div>

                    <div class="row v-form-row">
                        <div class="col-12">
                            <label for="vaddress" class="v-label">Full Street Address</label>
                            <textarea class="form-control v-textarea" name="address" id="vaddress" rows="2" placeholder="Shop / Office / Street address..."></textarea>
                            <div class="invalid-feedback text-danger small mt-1" id="err_address"></div>
                        </div>
                    </div>

                    {{-- Section 4: Financials & Balance --}}
                    <div class="modal-section-title mt-2">
                        <span class="v-section-num">4</span> Initial Financials &amp; Opening Balance
                    </div>
                    <div class="row v-form-row mb-0">
                        <div class="col-md-7">
                            <label for="opening_balance" class="v-label">
                                Opening Balance (Payable to Supplier)
                            </label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light text-muted font-weight-bold" style="border-radius: 8px 0 0 8px; border: 1.5px solid #cbd5e1; border-right: none; height: 39px; font-size: 0.8rem;">PKR</span>
                                </div>
                                <input type="number" step="any" class="form-control v-input font-weight-bold" name="opening_balance" id="opening_balance" placeholder="0.00" value="0.00" style="border-radius: 0 8px 8px 0 !important;" />
                            </div>
                            <div class="invalid-feedback text-danger small mt-1" id="err_opening_balance"></div>
                            <small class="text-muted d-block mt-1" style="font-size: 0.73rem;">
                                Existing ledger liability. Enter 0.00 if there is no previous balance.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="v-modal-footer">
                    <button type="button" class="btn btn-outline-secondary px-4 font-weight-bold" data-dismiss="modal" data-bs-dismiss="modal" style="border-radius: 8px; height: 38px; font-size: 0.83rem;">
                        Cancel
                    </button>
                    @canany(['vendors.create', 'vendors.edit'])
                        <button type="submit" class="btn btn-primary px-4 font-weight-bold shadow-sm" id="btnSaveVendor" style="border-radius: 8px; height: 38px; font-size: 0.84rem; background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); border: none;">
                            <i class="fas fa-check mr-1"></i> Save Vendor
                        </button>
                    @endcanany
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('js')
<script>
    $(document).ready(function() {
        let vendorDataTable = null;
        let currentPageLength = 15;
        let currentRecordCount = {{ count($vendors) }};

        function initVendorDataTable(recordCount) {
            currentRecordCount = typeof recordCount === 'number' ? recordCount : currentRecordCount;
            const $vendorTable = $('#vendorsTable');
            const $emptyBar = $('#vendorEmptyCountBar');

            try {
                if ($.fn.DataTable && $.fn.DataTable.isDataTable($vendorTable)) {
                    $vendorTable.DataTable().destroy();
                    vendorDataTable = null;
                }

                const hasDataRows = $vendorTable.find('tbody tr:not(.empty-row)').length > 0;
                if ($.fn.DataTable && hasDataRows) {
                    $emptyBar.attr('style', 'display:none !important;');
                    vendorDataTable = $vendorTable.DataTable({
                        "searching": false,
                        "pageLength": currentPageLength,
                        "lengthMenu": [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
                        "order": [],
                        "dom": "<'v-dt-top'l<'v-dt-count'>><'v-table-scroll'tr><'v-dt-bottom'ip>",
                        "drawCallback": function() {
                            $('.v-dt-count').html(
                                '<span class="vendor-count-pill">Showing <strong id="vendorRecordTotal">' +
                                currentRecordCount +
                                '</strong> records</span>'
                            );
                        }
                    });

                    $vendorTable.off('length.dt.vendorLen').on('length.dt.vendorLen', function(e, settings, len) {
                        currentPageLength = len;
                    });
                } else {
                    $emptyBar.attr('style', 'display:flex !important;');
                    $('#vendorTotalCountFallback').text(currentRecordCount);
                }
            } catch (e) {
                console.error('DataTable initialization error:', e);
            }
        }

        initVendorDataTable({{ count($vendors) }});

        // ── Live AJAX Search & Filters ────────────────────────────────
        let filterTimer = null;
        let filterXhr = null;
        let suppressFilterFetch = false;

        function fetchVendorsAjax() {
            if (suppressFilterFetch) return;

            const params = {
                search: ($('#vend_search_input').val() || '').trim(),
                party_type: $('#vend_filter_party_type').val() || '',
                province: $('#vend_filter_province').val() || '',
                city: $('#vend_filter_city').val() || '',
                area: $('#vend_filter_area').val() || ''
            };

            if (filterXhr && filterXhr.readyState !== 4) {
                filterXhr.abort();
            }

            $('#vendSearchSpinner').show();
            $('#vendorTableWrap').addClass('is-loading');

            // Sync URL cleanly without page reload
            try {
                const urlParams = new URLSearchParams();
                Object.keys(params).forEach(function(k) {
                    if (params[k]) urlParams.set(k, params[k]);
                });
                const qs = urlParams.toString();
                const nextUrl = window.location.pathname + (qs ? ('?' + qs) : '');
                window.history.replaceState(null, '', nextUrl);
            } catch (err) {}

            filterXhr = $.ajax({
                url: "{{ route('vendors.index', [], false) }}",
                type: 'GET',
                data: params,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(res) {
                    $('#vendSearchSpinner').hide();
                    $('#vendorTableWrap').removeClass('is-loading');
                    if (res && res.success) {
                        const $table = $('#vendorsTable');
                        if ($.fn.DataTable && $.fn.DataTable.isDataTable($table)) {
                            $table.DataTable().destroy();
                        }
                        $('#vendorsTableBody').html(res.rows_html || '');
                        $('#vendorsMobileCards').html(res.mobile_html || '');
                        initVendorDataTable(parseInt(res.count || 0, 10));
                    }
                },
                error: function(xhr, status) {
                    if (status === 'abort') return;
                    $('#vendSearchSpinner').hide();
                    $('#vendorTableWrap').removeClass('is-loading');
                }
            });
        }

        $('#vend_search_input').on('input', function() {
            clearTimeout(filterTimer);
            filterTimer = setTimeout(fetchVendorsAjax, 220);
        });

        $('#vend_filter_party_type, #vend_filter_province, #vend_filter_city, #vend_filter_area').on('change', function() {
            clearTimeout(filterTimer);
            filterTimer = setTimeout(fetchVendorsAjax, 80);
        });

        $('#btnResetVendorFilters').on('click', function() {
            suppressFilterFetch = true;
            $('#vend_search_input').val('');
            $('#vend_filter_party_type').val('');
            $('#vend_filter_province').val('').trigger('change');
            $('#vend_filter_city').val('').trigger('change');
            $('#vend_filter_area').val('');
            suppressFilterFetch = false;
            fetchVendorsAjax();
        });

        // ── Vendor Details Modal (Click Row or View Icon) ─────────────
        let currentDetailVendor = null;

        function openVendorDetailsModal(v, ledgerUrl) {
            if (!v || !v.id) return;
            currentDetailVendor = v;

            const isBoth = ((v.party_type || '').toLowerCase() === 'both' || v.linked_customer_id);
            $('#detVendorName').text(v.name || 'Vendor Details');
            $('#detVendorRoleBadge').text(isBoth ? 'Both (Cust & Vend)' : 'Vendor Only');

            const locParts = [v.area, v.city, v.province].filter(function(x) { return x && String(x).trim() !== ''; });
            $('#detVendorLocationSub').text(locParts.length ? locParts.join(', ') : 'Supplier Profile');

            $('#detVendorPhone').text(v.phone || '—');
            $('#detVendorEmail').text(v.email || '—');
            const obNum = parseFloat(String(v.opening_balance || '0').replace(/,/g, '')) || 0;
            $('#detVendorBalance').text('Rs. ' + obNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
            $('#detVendorCnic').text(v.cnic || '—');
            $('#detVendorNtn').text(v.ntn_number || '—');
            $('#detVendorStrn').text(v.strn_number || '—');
            $('#detVendorProvince').text(v.province || '—');
            $('#detVendorCity').text(v.city || '—');
            $('#detVendorArea').text(v.area || '—');
            $('#detVendorAddress').text(v.address || '—');

            $('#detVendorLedgerBtn').attr('href', ledgerUrl || ('/vendor/' + v.id + '/ledger'));
            $('#vendorDetailsModal').modal('show');
        }

        $(document).on('click', '.view-vendor-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $btn = $(this);
            let v = null;
            try { v = JSON.parse($btn.attr('data-vendor') || '{}'); } catch (err) {}
            openVendorDetailsModal(v, $btn.attr('data-ledger-url'));
        });

        $(document).on('click', '.vendor-clickable-row', function(e) {
            if ($(e.target).closest('a, button, .vendor-row-actions, .vendor-mcard-actions').length) {
                return;
            }
            const $row = $(this);
            let v = null;
            try { v = JSON.parse($row.attr('data-vendor') || '{}'); } catch (err) {}
            openVendorDetailsModal(v, $row.attr('data-ledger-url'));
        });

        $('#detVendorEditBtn').on('click', function() {
            if (!currentDetailVendor || !currentDetailVendor.id) return;
            const targetId = currentDetailVendor.id;
            $('#vendorDetailsModal').modal('hide');
            setTimeout(function() {
                const $rowBtn = $('#vendor-row-' + targetId + ' .edit-btn, #mcard-' + targetId + ' .edit-btn').first();
                if ($rowBtn.length) {
                    $rowBtn.trigger('click');
                }
            }, 180);
        });

        // ── Add / Edit Vendor Modal Logic ─────────────────────────────
        let modalTouchedByUser = false;
        let activeEditRequestId = 0;

        $('#vendorForm').on('input change', 'input, select, textarea', function(e) {
            if (e.originalEvent) {
                modalTouchedByUser = true;
            }
        });

        function clearModalErrors() {
            $('#vendorForm').find('.is-invalid').removeClass('is-invalid');
            $('#vendorForm').find('.invalid-feedback').text('').hide();
            $('#vendorFormAlert').addClass('d-none');
            $('#vendorFormAlertMsg').text('');
        }

        function setSyncBadge(state, text) {
            const $badge = $('#modalSyncBadge');
            const $icon = $('#modalSyncIcon');
            const $txt = $('#modalSyncText');
            $badge.removeClass('is-syncing is-synced');
            if (state === 'syncing') {
                $icon.attr('class', 'fas fa-sync-alt fa-spin');
                $txt.text(text || 'Syncing...');
                $badge.addClass('is-syncing');
            } else if (state === 'synced') {
                $icon.attr('class', 'fas fa-check-circle');
                $txt.text(text || 'Up to date');
                $badge.addClass('is-synced');
                setTimeout(function() {
                    $badge.fadeOut(250, function() {
                        $badge.removeClass('is-synced').css('display', '');
                    });
                }, 1200);
            }
        }

        function setSelectSafely($sel, value) {
            const val = (value !== null && value !== undefined) ? String(value).trim() : '';
            if (!val) {
                $sel.val('');
                return '';
            }
            let matched = null;
            const lower = val.toLowerCase();
            $sel.find('option').each(function() {
                if (($(this).val() || '').trim().toLowerCase() === lower) {
                    matched = $(this).val();
                    return false;
                }
            });
            if (matched === null) {
                $sel.append(new Option(val, val, false, false));
                matched = val;
            }
            $sel.val(matched);
            return matched;
        }

        function populateVendorModal(v) {
            $('#vendor_id').val(v.id);
            $('#vname').val(v.name || '');
            const pType = ((v.party_type || '').toLowerCase() === 'both' || v.linked_customer_id) ? 'both' : 'vendor';
            $('#vparty_type').val(pType);
            $('#vphone').val(v.phone || '');
            $('#vemail').val(v.email || '');
            $('#vcnic').val(v.cnic || '');
            $('#vntn').val(v.ntn_number || '');
            $('#vstrn').val(v.strn_number || '');

            const rawOb = (v.opening_balance !== null && v.opening_balance !== undefined && v.opening_balance !== '')
                ? parseFloat(String(v.opening_balance).replace(/,/g, ''))
                : 0;
            $('#opening_balance').val(isNaN(rawOb) ? '0.00' : rawOb);
            $('#vaddress').val(v.address || '');

            setSelectSafely($('#vprovince'), v.province);
            $('#vprovince').trigger('change.locationCascade');
            setSelectSafely($('#vcity'), v.city);
            $('#vcity').trigger('change.locationCascade');
            setSelectSafely($('#varea'), v.area);
        }

        // Open Modal for Create
        $(document).on('click', '#btnAddVendor', function(e) {
            e.preventDefault();
            activeEditRequestId++;
            modalTouchedByUser = false;
            $('#vendorForm')[0].reset();
            clearModalErrors();
            setSyncBadge('none');
            $('#vendor_id').val('');
            $('#opening_balance').val('0.00');
            $('#vparty_type').val('vendor');
            $('#vprovince').val('').trigger('change.locationCascade');
            $('#vcity').val('').trigger('change.locationCascade');
            $('#varea').val('');
            $('#modalTitleIcon').html('<i class="fas fa-truck"></i>');
            $('#modalTitle').text('New Vendor');
            $('#modalSubtitle').text('Register a new supplier profile and opening balance');
            $('#vendorModal').modal('show');
            setTimeout(function() { $('#vname').focus(); }, 220);
        });

        // Open Modal IMMEDIATELY for Edit with Click Animation + Background Fresh Sync
        $(document).on('click', '.edit-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $btn = $(this);
            const id = $btn.attr('data-id') || $btn.data('id');
            if (!id) {
                Swal.fire('Error', 'Vendor ID is missing.', 'error');
                return;
            }

            $btn.removeClass('is-clicked');
            void $btn[0].offsetWidth;
            $btn.addClass('is-clicked');
            const originalIconHtml = $btn.data('orig-html') || $btn.html();
            $btn.data('orig-html', originalIconHtml);
            $btn.html('<i class="fas fa-spinner fa-spin"></i>');

            const $row = $btn.closest('tr, .vendor-mcard');
            $row.removeClass('vendor-row-pulse');
            void ($row[0] && $row[0].offsetWidth);
            $row.addClass('vendor-row-pulse');

            clearModalErrors();
            modalTouchedByUser = false;
            const reqToken = ++activeEditRequestId;

            let prefillVendor = null;
            try {
                const rawAttr = $btn.attr('data-vendor');
                if (rawAttr) {
                    prefillVendor = JSON.parse(rawAttr);
                }
            } catch (parseErr) {}

            $('#modalTitleIcon').html('<i class="fas fa-edit"></i>');
            $('#modalTitle').text('Edit Vendor');
            $('#modalSubtitle').text(prefillVendor && prefillVendor.name ? ('Editing: ' + prefillVendor.name) : 'Loading vendor details...');

            if (prefillVendor && prefillVendor.id) {
                populateVendorModal(prefillVendor);
                setSyncBadge('syncing', 'Syncing...');
            } else {
                $('#vendorForm')[0].reset();
                $('#vendor_id').val(id);
                setSyncBadge('syncing', 'Loading...');
            }

            $('#vendorModal').modal('show');
            setTimeout(function() { $('#vname').focus(); }, 220);

            $.ajax({
                url: "/vendor/edit/" + id,
                type: 'GET',
                headers: { 'Accept': 'application/json' },
                success: function(res) {
                    $btn.html(originalIconHtml);
                    setTimeout(function() { $btn.removeClass('is-clicked'); }, 350);

                    if (reqToken !== activeEditRequestId) return;

                    if (res && res.success && res.vendor) {
                        if (!modalTouchedByUser) {
                            populateVendorModal(res.vendor);
                            $('#modalSubtitle').text('Editing: ' + (res.vendor.name || 'Vendor'));
                        }
                        setSyncBadge('synced', 'Verified');
                    } else {
                        setSyncBadge('none');
                        if (!prefillVendor) {
                            $('#vendorModal').modal('hide');
                            Swal.fire('Error', (res && res.message) ? res.message : 'Unable to load vendor details.', 'error');
                        }
                    }
                },
                error: function(xhr) {
                    $btn.html(originalIconHtml).removeClass('is-clicked');
                    if (reqToken !== activeEditRequestId) return;

                    setSyncBadge('none');
                    if (!prefillVendor) {
                        $('#vendorModal').modal('hide');
                        const errMsg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Unable to communicate with server.';
                        Swal.fire('Error', errMsg, 'error');
                    }
                }
            });
        });

        // AJAX Form Submission with inline field error display
        $('#vendorForm').on('submit', function(e) {
            e.preventDefault();
            const $form = $(this);
            const $submitBtn = $form.find('#btnSaveVendor');
            const originalBtnHtml = $submitBtn.html();

            clearModalErrors();
            $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Saving...');

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    $submitBtn.prop('disabled', false).html(originalBtnHtml);
                    if (response.success) {
                        $('#vendorModal').modal('hide');
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message || 'Vendor saved successfully.',
                            timer: 1300,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        $('#vendorFormAlertMsg').text(response.message || 'An error occurred while saving.');
                        $('#vendorFormAlert').removeClass('d-none');
                    }
                },
                error: function(xhr) {
                    $submitBtn.prop('disabled', false).html(originalBtnHtml);
                    let firstErrorField = null;

                    if (xhr.status === 422 && xhr.responseJSON) {
                        const errors = xhr.responseJSON.errors || {};
                        let errorList = [];

                        $.each(errors, function(field, messages) {
                            const msg = Array.isArray(messages) ? messages[0] : messages;
                            errorList.push(msg);

                            let $input = $form.find('[name="' + field + '"]');
                            if ($input.length) {
                                $input.addClass('is-invalid');
                                let $errContainer = $('#err_' + field);
                                if ($errContainer.length) {
                                    $errContainer.text(msg).show();
                                }
                                if (!firstErrorField) {
                                    firstErrorField = $input;
                                }
                            }
                        });

                        const topMsg = xhr.responseJSON.message || errorList[0] || 'Please correct the highlighted fields.';
                        $('#vendorFormAlertMsg').text(topMsg);
                        $('#vendorFormAlert').removeClass('d-none');

                        if (firstErrorField) {
                            firstErrorField.focus();
                        }
                    } else {
                        let errMsg = 'Failed to save vendor. Please check inputs and try again.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errMsg = xhr.responseJSON.message;
                        }
                        $('#vendorFormAlertMsg').text(errMsg);
                        $('#vendorFormAlert').removeClass('d-none');
                    }
                }
            });
        });

        // SweetAlert Delete with AJAX
        $(document).on('click', '.delete-vendor-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const url = $(this).data('url');
            const name = $(this).data('name') || 'this vendor';

            Swal.fire({
                title: 'Delete Vendor?',
                text: 'Are you sure you want to delete "' + name + '"? This will remove the vendor record.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'GET',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: 'Vendor deleted successfully.',
                                timer: 1300,
                                showConfirmButton: false
                            }).then(() => {
                                fetchVendorsAjax();
                            });
                        },
                        error: function() {
                            Swal.fire('Error', 'Unable to delete vendor.', 'error');
                        }
                    });
                }
            });
        });
    });
</script>

@include('admin_panel.partials.location_selector_script')
<script>
    $(document).ready(function() {
        setupLocationCascade({
            province: '#vend_filter_province',
            city: '#vend_filter_city',
            area: '#vend_filter_area'
        });
        setupLocationCascade({
            province: '#vprovince',
            city: '#vcity',
            area: '#varea'
        });
    });
</script>
@endsection
