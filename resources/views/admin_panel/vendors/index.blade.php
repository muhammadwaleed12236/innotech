@extends('admin_panel.layout.app')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    .vendor-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 50px;
    }

    /* ── Header Card ─────────────────────────────────────────── */
    .vendor-header {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #e2e8f0;
        border-left: 4px solid #4f46e5;
        padding: 20px 26px;
        border-radius: 14px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .vendor-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
    }
    .vendor-eyebrow-badge {
        background: #eef2ff;
        color: #4338ca;
        border: 1px solid #c7d2fe;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 6px;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }
    .vendor-title {
        font-weight: 800;
        font-size: 1.4rem;
        color: #0f172a;
        margin: 0 0 3px 0;
        letter-spacing: -0.02em;
        display: flex;
        align-items: center;
        gap: 10px;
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
        font-size: 0.95rem;
        box-shadow: 0 3px 10px rgba(79, 70, 229, 0.25);
    }
    .vendor-sub {
        font-size: 0.84rem;
        color: #64748b;
    }

    /* Action Buttons Hub */
    .vendor-action-hub {
        display: flex;
        gap: 9px;
        flex-wrap: wrap;
        align-items: center;
    }
    .btn-vendor-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #ffffff !important;
        border: none;
        height: 39px;
        padding: 0 18px;
        font-size: 0.85rem;
        font-weight: 600;
        border-radius: 9px;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.28);
        transition: all 0.16s cubic-bezier(0.16, 1, 0.3, 1);
        display: inline-flex;
        align-items: center;
        gap: 7px;
        cursor: pointer;
        text-decoration: none !important;
    }
    .btn-vendor-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(79, 70, 229, 0.38);
    }
    .btn-vendor-primary:active {
        transform: scale(0.96);
    }
    .btn-vendor-sub {
        background: #ffffff;
        color: #334155 !important;
        border: 1px solid #cbd5e1;
        height: 39px;
        padding: 0 14px;
        font-size: 0.83rem;
        font-weight: 600;
        border-radius: 9px;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .btn-vendor-sub:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a !important;
        transform: translateY(-1px);
    }

    /* ── KPI Stat Cards ──────────────────────────────────────── */
    .vendor-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    .vendor-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        padding: 16px 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.02);
        display: flex;
        align-items: center;
        gap: 14px;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        position: relative;
        overflow: hidden;
    }
    .vendor-stat-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 3px;
        opacity: 0.85;
    }
    .vendor-stat-card.accent-primary::before { background: linear-gradient(90deg, #4f46e5, #818cf8); }
    .vendor-stat-card.accent-success::before { background: linear-gradient(90deg, #059669, #34d399); }
    .vendor-stat-card.accent-info::before    { background: linear-gradient(90deg, #0284c7, #38bdf8); }
    .vendor-stat-card.accent-warning::before { background: linear-gradient(90deg, #d97706, #fbbf24); }
    .vendor-stat-card:hover {
        transform: translateY(-2px);
        border-color: #cbd5e1;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }
    .vendor-stat-icon {
        width: 46px;
        height: 46px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .vendor-stat-icon.primary { background: #eef2ff; color: #4f46e5; }
    .vendor-stat-icon.success { background: #ecfdf5; color: #059669; }
    .vendor-stat-icon.info    { background: #e0f2fe; color: #0284c7; }
    .vendor-stat-icon.warning { background: #fef3c7; color: #d97706; }
    .vendor-stat-val {
        font-weight: 800;
        font-size: 1.28rem;
        color: #0f172a;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .vendor-stat-lbl {
        font-size: 0.78rem;
        color: #64748b;
        font-weight: 600;
        margin-top: 2px;
    }

    /* ── Filter Bar ──────────────────────────────────────────── */
    .vendor-filter-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 13px;
        padding: 13px 16px;
        margin-bottom: 18px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.03);
    }
    .v-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .v-filter-search {
        flex: 1 1 230px;
        position: relative;
    }
    .v-filter-search i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
    }
    .v-filter-select {
        flex: 0 1 155px;
        min-width: 135px;
    }
    .v-filter-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .v-ctrl {
        height: 38px !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 0.84rem !important;
        color: #1e293b !important;
        background-color: #ffffff !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .v-ctrl:focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
        outline: none;
    }

    /* ── Main Directory Card & Table ─────────────────────────── */
    .vendor-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .vendor-card-header {
        padding: 15px 22px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .vendor-count-pill {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 4px 11px;
        border-radius: 999px;
    }

    .vendor-table-wrap {
        padding: 14px 18px 18px 18px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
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
        padding: 12px 14px !important;
        white-space: nowrap;
        vertical-align: middle !important;
    }
    .datanew thead th:first-child { border-top-left-radius: 8px; }
    .datanew thead th:last-child  { border-top-right-radius: 8px; }
    .datanew tbody td {
        padding: 12px 14px !important;
        vertical-align: middle !important;
        font-size: 0.85rem;
        border-bottom: 1px solid #f1f5f9 !important;
        color: #1e293b;
        transition: background-color 0.2s ease;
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

    /* DataTables Polish */
    .vendor-table-wrap .dataTables_wrapper .dataTables_filter input {
        height: 34px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        padding: 4px 12px;
        font-size: 0.83rem;
        margin-left: 8px;
        outline: none;
    }
    .vendor-table-wrap .dataTables_wrapper .dataTables_filter input:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
    }
    .vendor-table-wrap .dataTables_wrapper .dataTables_length select {
        height: 32px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        padding: 2px 8px;
        font-size: 0.82rem;
        margin: 0 5px;
    }
    .vendor-table-wrap .dataTables_wrapper .dataTables_info {
        font-size: 0.8rem;
        color: #64748b;
        padding-top: 10px;
    }
    .vendor-table-wrap .dataTables_wrapper .dataTables_paginate .pagination {
        margin-top: 6px;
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
        font-size: 0.82rem;
    }

    /* Avatar & Pills (BS4-safe explicit classes) */
    .vendor-identity {
        display: flex;
        align-items: center;
        gap: 11px;
    }
    .vendor-avatar {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        color: #4338ca;
        font-weight: 800;
        font-size: 0.92rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid #c7d2fe;
    }
    .v-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 600;
        line-height: 1.4;
        white-space: nowrap;
    }
    .v-pill-both   { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
    .v-pill-vendor { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }
    .v-pill-phone  { background: #f8fafc; color: #0f172a; border: 1px solid #e2e8f0; font-size: 0.76rem; padding: 3px 9px; text-decoration: none !important; }
    .v-pill-phone:hover { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
    .v-pill-cnic   { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; font-family: ui-monospace, monospace; }
    .v-pill-ntn    { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
    .v-pill-strn   { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .v-pill-prov   { background: #f5f3ff; color: #5b21b6; border: 1px solid #ddd6fe; font-size: 0.75rem; padding: 3px 9px; }

    /* ── Action Buttons + Click Animations ───────────────────── */
    .vendor-row-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        justify-content: flex-end;
    }
    .vendor-row-actions .btn-action {
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 0.84rem;
        transition: all 0.14s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none !important;
        cursor: pointer;
        position: relative;
    }
    .vendor-row-actions .btn-action:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
    }
    .vendor-row-actions .btn-action:active,
    .vendor-mcard-actions .edit-btn:active {
        transform: scale(0.9) !important;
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

    /* Animated click pulse on Edit button */
    .btn-edit.is-clicked {
        background: #10b981 !important;
        color: #ffffff !important;
        border-color: #059669 !important;
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.55) !important;
        animation: editBtnRipple 0.55s ease-out;
    }
    @keyframes editBtnRipple {
        0%   { transform: scale(0.88); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.55); }
        60%  { transform: scale(1.06); box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
        100% { transform: scale(1);    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* ── Modal Styling & Snappy Open Animation ───────────────── */
    #vendorModal .modal-dialog {
        transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.18s ease !important;
        transform: translateY(18px) scale(0.97);
    }
    #vendorModal.show .modal-dialog {
        transform: translateY(0) scale(1);
    }
    .v-modal-content {
        border: none;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22);
    }
    .v-modal-header {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        padding: 16px 24px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .v-modal-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .v-modal-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #eef2ff;
        color: #4f46e5;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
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

    /* Form Grid & Inputs inside Modal (BS4-safe gutters) */
    .v-modal-body {
        padding: 20px 24px 22px 24px;
        max-height: 78vh;
        overflow-y: auto;
        background: #ffffff;
    }
    .modal-section-title {
        font-size: 0.74rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #475569;
        margin: 4px 0 12px 0;
        padding-bottom: 7px;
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
        margin-bottom: 14px;
    }
    .v-form-row > [class*="col-"] {
        padding-left: 8px;
        padding-right: 8px;
        margin-bottom: 6px;
    }
    .v-label {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.8rem;
        margin-bottom: 5px;
        display: block;
    }
    .v-input {
        height: 40px !important;
        border-radius: 9px !important;
        border: 1.5px solid #cbd5e1 !important;
        padding: 7px 12px !important;
        font-size: 0.87rem !important;
        color: #0f172a !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .v-input:focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
    }
    .v-textarea {
        border-radius: 9px !important;
        border: 1.5px solid #cbd5e1 !important;
        padding: 9px 12px !important;
        font-size: 0.87rem !important;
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
        height: 40px;
        border-top-right-radius: 9px !important;
        border-bottom-right-radius: 9px !important;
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
        padding: 14px 24px;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    /* Mobile Cards View (< 768px) */
    .mobile-vendor-cards {
        display: none;
        padding: 14px;
        flex-direction: column;
        gap: 12px;
    }
    .vendor-mcard {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 15px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        transition: background-color 0.25s ease;
    }
    .vendor-mcard.vendor-row-pulse {
        animation: rowFlash 0.85s ease;
    }
    .vendor-mcard-hdr {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    .vendor-mcard-title {
        font-weight: 700;
        font-size: 0.96rem;
        color: #0f172a;
    }
    .vendor-mcard-details {
        display: flex;
        flex-direction: column;
        gap: 6px;
        font-size: 0.83rem;
        color: #475569;
        padding: 8px 0;
    }
    .vendor-mcard-actions {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 8px;
        margin-top: 10px;
        padding-top: 10px;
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
            padding: 16px;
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
            height: 40px;
            font-size: 0.8rem;
            padding: 0 8px;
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

    {{-- Header Row --}}
    <div class="vendor-header">
        <div>
            <div class="vendor-eyebrow">
                <span class="vendor-eyebrow-badge">ERP Payables</span>
                <span class="text-muted small">&bull; Supplier Directory</span>
            </div>
            <h3 class="vendor-title">
                <span class="vendor-title-icon"><i class="fas fa-truck"></i></span>
                <span>Vendor Management</span>
            </h3>
            <div class="vendor-sub">Central supplier database, provinces &amp; locations, opening balances, and journal ledgers</div>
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
            <a href="{{ route('vendor.payments') }}" class="btn-vendor-sub" title="Record or View Payments">
                <i class="fas fa-money-check-alt text-success"></i> Payments
            </a>
            <a href="{{ url('vendor/bilties') }}" class="btn-vendor-sub" title="Logistics &amp; Bilties">
                <i class="fas fa-shipping-fast text-info"></i> Bilties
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

    {{-- Location & Keyword Filter Bar --}}
    <div class="vendor-filter-bar">
        <form method="GET" action="{{ route('vendors.index') }}" class="v-filter-form">
            <div class="v-filter-search">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control v-ctrl"
                    placeholder="Search vendor name, phone, email, address..."
                    value="{{ request('search') }}"
                    style="padding-left: 34px !important;">
            </div>

            <div class="v-filter-select">
                <select name="party_type" class="form-control v-ctrl">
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

            <div class="v-filter-actions">
                <button type="submit" class="btn btn-primary btn-sm px-3 font-weight-bold" style="height: 38px; border-radius: 8px; background: #4f46e5; border-color: #4f46e5;">
                    <i class="fas fa-search mr-1"></i> Search
                </button>
                <a href="{{ route('vendors.index') }}" class="btn btn-light border btn-sm px-3 text-secondary" title="Reset Filters" style="height: 38px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center;">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Main Content Card --}}
    <div class="vendor-card">
        <div class="vendor-card-header">
            <div class="font-weight-bold text-dark" style="font-size: 1rem;">
                <i class="fas fa-list mr-2 text-primary"></i>Vendor Directory
            </div>
            <div class="vendor-count-pill">Showing <strong>{{ count($vendors) }}</strong> records</div>
        </div>

        @if (session()->has('success'))
            <div class="alert alert-success d-flex align-items-center mx-4 mt-3 mb-0" style="border-radius: 10px; gap: 8px;">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div class="alert alert-danger mx-4 mt-3 mb-0" style="border-radius: 10px;">
                <i class="fas fa-exclamation-triangle mr-1"></i> {{ $errors->first() }}
            </div>
        @endif

        {{-- Desktop Table View --}}
        <div class="vendor-table-wrap">
            <table class="table table-hover datanew">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 48px;">#</th>
                        <th class="text-left">Vendor / Company</th>
                        <th class="text-left">Contact</th>
                        <th class="text-left">Tax Identifiers</th>
                        <th class="text-left">Opening Balance</th>
                        <th class="text-left">Province</th>
                        <th class="text-left">Location</th>
                        <th class="text-left">Address</th>
                        <th class="text-right pr-3" style="width: 135px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vendors as $key => $v)
                        @php
                            $vPayload = [
                                'id' => $v->id,
                                'name' => $v->name,
                                'party_type' => $v->party_type,
                                'linked_customer_id' => $v->linked_customer_id,
                                'phone' => $v->phone,
                                'email' => $v->email,
                                'cnic' => $v->cnic,
                                'ntn_number' => $v->ntn_number,
                                'strn_number' => $v->strn_number,
                                'opening_balance' => $v->opening_balance,
                                'province' => $v->province,
                                'city' => $v->city,
                                'area' => $v->area,
                                'address' => $v->address,
                            ];
                        @endphp
                        <tr id="vendor-row-{{ $v->id }}">
                            <td class="text-center font-weight-bold text-muted">{{ $key + 1 }}</td>
                            <td>
                                <div class="vendor-identity">
                                    <div class="vendor-avatar">
                                        {{ strtoupper(substr($v->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark" style="line-height: 1.25;">{{ $v->name }}</div>
                                        <div class="mt-1">
                                            @if(($v->party_type ?? '') === 'both' || !empty($v->linked_customer_id))
                                                <span class="v-pill v-pill-both" title="Party linked as both Vendor &amp; Customer">
                                                    <i class="fas fa-sync-alt"></i> Both (Cust &amp; Vend)
                                                </span>
                                            @else
                                                <span class="v-pill v-pill-vendor">Vendor</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    @if ($v->phone)
                                        <div>
                                            <a href="tel:{{ $v->phone }}" class="v-pill v-pill-phone">
                                                <i class="fas fa-phone-alt text-primary"></i> {{ $v->phone }}
                                            </a>
                                        </div>
                                    @endif
                                    @if ($v->email)
                                        <div class="small text-muted mt-1">
                                            <i class="fas fa-envelope mr-1 text-muted"></i>{{ $v->email }}
                                        </div>
                                    @endif
                                    @if (!$v->phone && !$v->email)
                                        <span class="text-muted small">—</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 4px;">
                                    @if ($v->cnic)
                                        <span class="v-pill v-pill-cnic">CNIC: {{ $v->cnic }}</span>
                                    @endif
                                    @if ($v->ntn_number)
                                        <span class="v-pill v-pill-ntn">NTN: {{ $v->ntn_number }}</span>
                                    @endif
                                    @if ($v->strn_number)
                                        <span class="v-pill v-pill-strn">STRN: {{ $v->strn_number }}</span>
                                    @endif
                                    @if (!$v->cnic && !$v->ntn_number && !$v->strn_number)
                                        <span class="text-muted small">—</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="font-weight-bold {{ (float)$v->opening_balance > 0 ? 'text-success' : 'text-muted' }}" style="font-variant-numeric: tabular-nums;">
                                    Rs. {{ number_format((float) $v->opening_balance, 2) }}
                                </div>
                                <span class="v-pill v-pill-vendor mt-1">Initial</span>
                            </td>
                            <td>
                                @if($v->province)
                                    <span class="v-pill v-pill-prov">
                                        <i class="fas fa-map"></i> {{ $v->province }}
                                    </span>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                @if($v->city || $v->area)
                                    @if($v->city)
                                        <div class="font-weight-bold text-dark" style="font-size: 0.84rem;">
                                            <i class="fas fa-map-marker-alt text-primary mr-1"></i>{{ $v->city }}
                                        </div>
                                    @endif
                                    @if($v->area)
                                        <small class="text-muted d-block">{{ $v->area }}</small>
                                    @endif
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-secondary small" title="{{ $v->address }}">
                                {{ Str::limit($v->address ?? '', 32) ?: '—' }}
                            </td>
                            <td class="text-right pr-3">
                                <div class="vendor-row-actions">
                                    <a href="{{ route('vendor.ledger', $v->id) }}" class="btn-action btn-ledger" title="View Journal Ledger">
                                        <i class="fas fa-book-open"></i>
                                    </a>
                                    @can('vendors.edit')
                                        <button type="button"
                                            class="btn-action btn-edit edit-btn"
                                            data-id="{{ $v->id }}"
                                            data-vendor='@json($vPayload)'
                                            title="Edit Vendor">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    @endcan
                                    @can('vendors.delete')
                                        <button type="button"
                                            class="btn-action btn-delete delete-vendor-btn"
                                            data-url="{{ url('vendor/delete/' . $v->id) }}"
                                            data-name="{{ $v->name }}"
                                            title="Delete Vendor">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="fas fa-truck fa-3x mb-3 text-secondary" style="opacity: 0.3;"></i>
                                    <div class="font-weight-bold" style="font-size: 1rem;">No Vendors Found</div>
                                    <small>Try clearing search filters or add a new vendor.</small>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards View (< 768px) --}}
        <div class="mobile-vendor-cards">
            @forelse ($vendors as $key => $v)
                @php
                    $vPayload = [
                        'id' => $v->id,
                        'name' => $v->name,
                        'party_type' => $v->party_type,
                        'linked_customer_id' => $v->linked_customer_id,
                        'phone' => $v->phone,
                        'email' => $v->email,
                        'cnic' => $v->cnic,
                        'ntn_number' => $v->ntn_number,
                        'strn_number' => $v->strn_number,
                        'opening_balance' => $v->opening_balance,
                        'province' => $v->province,
                        'city' => $v->city,
                        'area' => $v->area,
                        'address' => $v->address,
                    ];
                @endphp
                <div class="vendor-mcard" id="mcard-{{ $v->id }}">
                    <div class="vendor-mcard-hdr">
                        <div class="vendor-identity">
                            <div class="vendor-avatar">
                                {{ strtoupper(substr($v->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="vendor-mcard-title">{{ $v->name }}</div>
                                @if(($v->party_type ?? '') === 'both' || !empty($v->linked_customer_id))
                                    <span class="v-pill v-pill-both mt-1">Both</span>
                                @endif
                            </div>
                        </div>
                        <span class="badge bg-light text-dark border">#{{ $key + 1 }}</span>
                    </div>

                    <div class="vendor-mcard-details">
                        @if ($v->phone)
                            <div><i class="fas fa-phone mr-2 text-primary"></i><strong>Phone:</strong> {{ $v->phone }}</div>
                        @endif
                        @if ($v->email)
                            <div><i class="fas fa-envelope mr-2 text-muted"></i><strong>Email:</strong> {{ $v->email }}</div>
                        @endif
                        @if ($v->cnic)
                            <div><i class="fas fa-id-card mr-2 text-secondary"></i><strong>CNIC:</strong> {{ $v->cnic }}</div>
                        @endif
                        @if ($v->province)
                            <div><i class="fas fa-map mr-2 text-primary"></i><strong>Province:</strong> {{ $v->province }}</div>
                        @endif
                        @if ($v->city || $v->area)
                            <div><i class="fas fa-map-marker-alt mr-2 text-primary"></i><strong>Location:</strong> {{ $v->city ?: '—' }}{{ $v->area ? ' ('.$v->area.')' : '' }}</div>
                        @endif
                        <div><i class="fas fa-wallet mr-2 text-success"></i><strong>Opening Balance:</strong> <span class="text-success font-weight-bold">Rs. {{ number_format((float) $v->opening_balance, 2) }}</span></div>
                        @if ($v->address)
                            <div><i class="fas fa-home mr-2 text-muted"></i><strong>Address:</strong> {{ Str::limit($v->address ?? '', 50) }}</div>
                        @endif
                    </div>

                    <div class="vendor-mcard-actions">
                        <a href="{{ route('vendor.ledger', $v->id) }}" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                            <i class="fas fa-book-open mr-1"></i> Ledger
                        </a>
                        @can('vendors.edit')
                            <button type="button"
                                class="btn btn-sm btn-outline-success edit-btn"
                                data-id="{{ $v->id }}"
                                data-vendor='@json($vPayload)'
                                style="border-radius: 8px;">
                                <i class="fas fa-edit mr-1"></i> Edit
                            </button>
                        @endcan
                        @can('vendors.delete')
                            <button type="button"
                                class="btn btn-sm btn-outline-danger delete-vendor-btn"
                                data-url="{{ url('vendor/delete/' . $v->id) }}"
                                data-name="{{ $v->name }}"
                                style="border-radius: 8px;">
                                <i class="fas fa-trash-alt mr-1"></i> Delete
                            </button>
                        @endcan
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-muted">
                    No vendors found.
                </div>
            @endforelse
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
                                <h5 class="modal-title font-weight-bold text-dark mb-0" id="modalTitle" style="font-size: 1.05rem;">New Vendor</h5>
                                <span class="v-sync-badge" id="modalSyncBadge">
                                    <i class="fas fa-sync-alt fa-spin" id="modalSyncIcon"></i>
                                    <span id="modalSyncText">Syncing...</span>
                                </span>
                            </div>
                            <small class="text-muted" id="modalSubtitle" style="font-size: 0.76rem;">Enter supplier profile, tax details, and opening balance</small>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="font-size: 1.4rem; opacity: 0.65;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="v-modal-body">
                    {{-- Alert Box for General Exceptions / Top-level Feedback --}}
                    <div class="alert alert-danger d-none py-2 px-3 mb-3 small" id="vendorFormAlert" role="alert" style="border-radius: 9px;">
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
                                    <span class="input-group-text bg-light text-muted font-weight-bold" style="border-radius: 9px 0 0 9px; border: 1.5px solid #cbd5e1; border-right: none; height: 40px; font-size: 0.82rem;">PKR</span>
                                </div>
                                <input type="number" step="any" class="form-control v-input font-weight-bold" name="opening_balance" id="opening_balance" placeholder="0.00" value="0.00" style="border-radius: 0 9px 9px 0 !important;" />
                            </div>
                            <div class="invalid-feedback text-danger small mt-1" id="err_opening_balance"></div>
                            <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">
                                Existing ledger liability. Enter 0.00 if there is no previous balance.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="v-modal-footer">
                    <button type="button" class="btn btn-outline-secondary px-4 font-weight-bold" data-dismiss="modal" data-bs-dismiss="modal" style="border-radius: 9px; height: 39px; font-size: 0.84rem;">
                        Cancel
                    </button>
                    @canany(['vendors.create', 'vendors.edit'])
                        <button type="submit" class="btn btn-primary px-4 font-weight-bold shadow-sm" id="btnSaveVendor" style="border-radius: 9px; height: 39px; font-size: 0.85rem; background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); border: none;">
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
        // Initialize DataTable safely (skip when empty-state colspan row is present)
        try {
            const $vendorTable = $('.datanew');
            if ($.fn.DataTable && $vendorTable.length && $vendorTable.find('tbody td[colspan]').length === 0) {
                if ($.fn.DataTable.isDataTable($vendorTable)) {
                    $vendorTable.DataTable().destroy();
                }
                $vendorTable.DataTable({
                    "pageLength": 10,
                    "order": [],
                    "language": {
                        "search": "",
                        "searchPlaceholder": "Quick filter..."
                    },
                    "dom": "<'row mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                        "<'row'<'col-sm-12'tr>>" +
                        "<'row mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                });
            }
        } catch (e) {
            console.error('DataTable initialization error:', e);
        }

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

            // Populate cascading locations synchronously without wiping saved province/city/area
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
            const $btn = $(this);
            const id = $btn.attr('data-id') || $btn.data('id');
            if (!id) {
                Swal.fire('Error', 'Vendor ID is missing.', 'error');
                return;
            }

            // 1. Instant Click Animation & Row Highlight
            $btn.removeClass('is-clicked');
            void $btn[0].offsetWidth; // trigger reflow for clean animation replay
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

            // 2. Instant Prefill from Row Data + Open Modal Immediately (Zero Delay)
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

            // 3. Background AJAX Sync for Latest DB State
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
                            timer: 1400,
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
                                timer: 1400,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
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
