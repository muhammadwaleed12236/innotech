@extends('admin_panel.layout.app')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    .sale-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }

    /* ── Compact ERP Header Bar ──────────────────────────────── */
    .sale-header {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #4f46e5;
        padding: 12px 18px;
        border-radius: 12px;
        margin-bottom: 12px;
        box-shadow: 0 1px 6px rgba(15, 23, 42, 0.03);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .sale-title-group {
        display: flex;
        align-items: center;
        gap: 11px;
    }
    .sale-title-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        box-shadow: 0 3px 8px rgba(79, 70, 229, 0.24);
        flex-shrink: 0;
    }
    .sale-title {
        font-weight: 800;
        font-size: 1.1rem;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.015em;
        line-height: 1.2;
    }
    .sale-sub-inline {
        font-size: 0.77rem;
        color: #64748b;
        margin-top: 1px;
    }

    .sales-hdr-actions {
        display: flex;
        gap: 7px;
        flex-wrap: wrap;
        align-items: center;
    }
    .btn-sale-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #ffffff !important;
        border: none;
        height: 34px;
        padding: 0 15px;
        font-size: 0.81rem;
        font-weight: 600;
        border-radius: 8px;
        box-shadow: 0 3px 10px rgba(79, 70, 229, 0.24);
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        text-decoration: none !important;
        white-space: nowrap;
    }
    .btn-sale-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(79, 70, 229, 0.34);
    }
    .btn-sale-sub {
        background: #ffffff;
        color: #334155 !important;
        border: 1px solid #cbd5e1;
        height: 34px;
        padding: 0 11px;
        font-size: 0.8rem;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none !important;
        white-space: nowrap;
        cursor: pointer;
    }
    .btn-sale-sub:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a !important;
        transform: translateY(-1px);
    }

    /* ── Compact KPI Stat Strip ──────────────────────────────── */
    .sale-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }
    .sale-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 11px 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.02);
        display: flex;
        align-items: center;
        gap: 11px;
        position: relative;
        overflow: hidden;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    .sale-stat-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 2.5px;
    }
    .sale-stat-card.accent-primary::before { background: linear-gradient(90deg, #4f46e5, #818cf8); }
    .sale-stat-card.accent-success::before { background: linear-gradient(90deg, #059669, #34d399); }
    .sale-stat-card.accent-warning::before { background: linear-gradient(90deg, #d97706, #fbbf24); }
    .sale-stat-card.accent-info::before    { background: linear-gradient(90deg, #0284c7, #38bdf8); }
    .sale-stat-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(15, 23, 42, 0.05);
    }
    .sale-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .sale-stat-icon.primary { background: #eef2ff; color: #4f46e5; }
    .sale-stat-icon.success { background: #ecfdf5; color: #059669; }
    .sale-stat-icon.warning { background: #fef3c7; color: #d97706; }
    .sale-stat-icon.info    { background: #e0f2fe; color: #0284c7; }
    .sale-stat-val {
        font-weight: 800;
        font-size: 1.08rem;
        color: #0f172a;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .sale-stat-lbl {
        font-size: 0.72rem;
        color: #64748b;
        font-weight: 600;
    }

    /* ── Segmented Status Tabs ───────────────────────────────── */
    .sales-status-tabs {
        display: flex;
        align-items: center;
        gap: 6px;
        overflow-x: auto;
        padding: 4px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 12px;
        -webkit-overflow-scrolling: touch;
    }
    .sale-tab-btn {
        border: none;
        background: transparent;
        color: #475569 !important;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        cursor: pointer;
        text-decoration: none !important;
        transition: all 0.14s ease;
    }
    .sale-tab-btn:hover {
        background: rgba(255, 255, 255, 0.7);
        color: #0f172a !important;
    }
    .sale-tab-btn.is-active {
        background: #ffffff;
        color: #4f46e5 !important;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
    }
    .sale-tab-cnt {
        background: #e2e8f0;
        color: #334155;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 999px;
        font-variant-numeric: tabular-nums;
    }
    .sale-tab-btn.is-active .sale-tab-cnt {
        background: #eef2ff;
        color: #4f46e5;
    }

    /* ── Solid Clean Filter Bar ──────────────────────────────── */
    .sale-filter-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 11px 14px;
        margin-bottom: 12px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.025);
    }
    .sale-filter-bar label {
        font-size: 0.7rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 3px;
        display: block;
    }
    .s-ctrl {
        height: 35px !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 0.81rem !important;
        color: #1e293b !important;
        background-color: #ffffff !important;
        box-shadow: none !important;
    }
    .s-ctrl:focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
    }
    .sale-filter-bar .select2-container { width: 100% !important; }
    .sale-filter-bar .select2-container--default .select2-selection--single {
        height: 35px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        padding: 3px 8px !important;
        background-color: #ffffff !important;
    }
    .sale-filter-bar .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 27px !important;
        color: #1e293b !important;
        font-size: 0.81rem !important;
        padding-left: 0 !important;
    }
    .sale-filter-bar .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 33px !important;
    }

    /* ── Unified ERP Table Card ──────────────────────────────── */
    .sale-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.035);
    }
    .sale-table-wrap {
        padding: 10px 14px 14px 14px;
        transition: opacity 0.15s ease;
    }
    .sale-table-wrap.is-loading {
        opacity: 0.55;
        pointer-events: none;
    }
    .s-table-scroll {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    @media (min-width: 1200px) {
        .s-table-scroll {
            overflow: visible;
        }
    }

    .s-dt-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 8px;
        padding-bottom: 8px;
        border-bottom: 1px solid #f1f5f9;
    }
    .sale-table-wrap .dataTables_wrapper .dataTables_length,
    .sale-table-wrap .dataTables_wrapper .dataTables_filter {
        margin: 0 !important;
    }
    .sale-table-wrap .dataTables_wrapper .dataTables_length label,
    .sale-table-wrap .dataTables_wrapper .dataTables_filter label {
        margin: 0 !important;
        font-size: 0.8rem;
        color: #475569;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .sale-table-wrap .dataTables_wrapper .dataTables_length select {
        min-width: 72px !important;
        width: auto !important;
        height: 31px !important;
        line-height: 1.2 !important;
        padding: 3px 24px 3px 10px !important;
        border-radius: 7px !important;
        border: 1px solid #cbd5e1 !important;
        background-color: #f8fafc !important;
        color: #0f172a !important;
        font-weight: 600 !important;
        font-size: 0.8rem !important;
        margin: 0 !important;
    }
    .sale-table-wrap .dataTables_wrapper .dataTables_filter input {
        height: 31px !important;
        border-radius: 7px !important;
        border: 1px solid #cbd5e1 !important;
        padding: 3px 10px !important;
        font-size: 0.8rem !important;
        margin: 0 !important;
        min-width: 190px;
    }
    .sale-table-wrap .dataTables_wrapper .dataTables_info {
        font-size: 0.79rem;
        color: #64748b;
        padding-top: 0 !important;
    }
    .s-dt-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 10px;
    }
    .sale-table-wrap .dataTables_wrapper .dataTables_paginate .pagination {
        margin: 0 !important;
    }
    .sale-table-wrap .page-item.active .page-link {
        background-color: #4f46e5;
        border-color: #4f46e5;
        color: #fff;
    }
    .sale-table-wrap .page-link {
        color: #334155;
        border-radius: 6px;
        margin: 0 2px;
        font-size: 0.79rem;
        padding: 4px 9px;
    }

    /* Crisp Compact Single-Line ERP Table */
    .sale-datanew {
        width: 100% !important;
        margin-bottom: 0 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }
    .sale-datanew thead th {
        background: #f8fafc !important;
        color: #475569 !important;
        font-size: 0.71rem !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.045em;
        border-top: 1px solid #e2e8f0 !important;
        border-bottom: 1.5px solid #e2e8f0 !important;
        padding: 9px 10px !important;
        white-space: nowrap;
        vertical-align: middle !important;
    }
    .sale-datanew tbody td {
        padding: 8px 10px !important;
        vertical-align: middle !important;
        font-size: 0.82rem;
        border-bottom: 1px solid #f1f5f9 !important;
        color: #1e293b;
        white-space: nowrap;
        transition: background-color 0.14s ease;
    }
    .sale-datanew tbody tr.sale-row-clickable {
        cursor: pointer;
    }
    .sale-datanew tbody tr:hover td {
        background-color: #f8fafc;
    }

    .s-inv-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 700;
        font-size: 0.8rem;
        color: #4338ca;
        text-decoration: none !important;
    }
    .s-inv-code:hover { text-decoration: underline !important; }
    .s-pill {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 1.5px 6px;
        border-radius: 999px;
        font-size: 0.67rem;
        font-weight: 700;
        line-height: 1.3;
    }
    .s-pill-posted   { background: #dcfce7; color: #166534; }
    .s-pill-draft    { background: #fef3c7; color: #92400e; }
    .s-pill-booked   { background: #e0f2fe; color: #075985; }
    .s-pill-quot     { background: #eef2ff; color: #4338ca; }
    .s-pill-returned { background: #fee2e2; color: #991b1b; }
    .s-pill-exchange { background: #cffafe; color: #155e75; }

    .s-cust-inline {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        max-width: 210px;
    }
    .s-avatar-sm {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        background: #eef2ff;
        color: #4338ca;
        font-weight: 800;
        font-size: 0.72rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid #c7d2fe;
    }
    .s-cust-name {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 165px;
    }
    .s-items-preview {
        display: inline-block;
        max-width: 185px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        color: #64748b;
        font-size: 0.78rem;
    }

    .s-row-actions {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        justify-content: flex-end;
    }
    .s-row-actions .btn-action {
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 0.76rem;
        transition: all 0.14s ease;
        text-decoration: none !important;
        cursor: pointer;
    }
    .s-row-actions .btn-action:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }
    .s-row-actions .btn-action.btn-view:hover  { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
    .s-row-actions .btn-action.btn-print:hover { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
    .s-row-actions .btn-action.btn-more:hover  { background: #f1f5f9; color: #0f172a; border-color: #cbd5e1; }

    .dropdown-menu {
        border: 1px solid #e2e8f0 !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 25px -3px rgba(15, 23, 42, 0.16) !important;
        padding: 5px !important;
        z-index: 1065 !important;
    }
    .dropdown-item {
        font-size: 0.79rem !important;
        font-weight: 600 !important;
        color: #334155 !important;
        border-radius: 6px !important;
        padding: 6px 11px !important;
    }
    .dropdown-item:hover {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }

    #viewSaleModal .modal-dialog { max-width: 920px; }
    #viewSaleModal .modal-body { max-height: calc(100vh - 180px); overflow-y: auto; }

    @media (max-width: 991px) {
        .sale-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>

<div class="sale-page container-fluid px-3 px-md-4 pt-3">

    {{-- Compact ERP Header --}}
    <div class="sale-header">
        <div class="sale-title-group">
            <span class="sale-title-icon"><i class="fas fa-shopping-cart"></i></span>
            <div>
                <h4 class="sale-title">Sales Management</h4>
                <div class="sale-sub-inline">Invoices, bookings, quotations &amp; click any row to view invoice</div>
            </div>
        </div>

        <div class="sales-hdr-actions">
            @can('sales.create')
                <a class="btn-sale-primary" href="{{ route('sale.add') }}">
                    <i class="fas fa-plus"></i> Add Sale
                </a>
            @endcan

            <a class="btn-sale-sub" href="{{ url('bookings') }}">
                <i class="fas fa-bookmark text-info"></i> Bookings
            </a>

            <a class="btn-sale-sub" href="{{ route('sale.return.index') }}">
                <i class="fas fa-undo text-danger"></i> Returns
            </a>

            <div class="dropdown">
                <button class="btn-sale-sub dropdown-toggle" type="button" id="saleToolsDropdown" data-toggle="dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-ellipsis-v text-secondary"></i> Tools
                </button>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="saleToolsDropdown" style="min-width: 195px;">
                    <a class="dropdown-item" href="{{ route('sale.add', ['type' => 'quotation']) }}">
                        <i class="fas fa-file-alt text-warning mr-2"></i> New Quotation
                    </a>
                    <a class="dropdown-item" href="{{ route('sale.return.create') }}">
                        <i class="fas fa-undo text-danger mr-2"></i> Direct Return
                    </a>
                    @can('sales.create')
                        <div class="dropdown-divider my-1"></div>
                        <button type="button" class="dropdown-item" id="btnOpenImportSaleModal" data-toggle="modal" data-target="#importSaleModal" data-bs-toggle="modal" data-bs-target="#importSaleModal">
                            <i class="fas fa-file-import text-success mr-2"></i> Import HTML / PDF
                        </button>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-2" role="alert" style="border-radius: 9px;">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="outline: none;"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 mb-2" role="alert" style="border-radius: 9px;">
            <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="outline: none;"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif

    {{-- KPI Stat Strip --}}
    <div class="sale-stats-grid">
        <div class="sale-stat-card accent-primary">
            <div class="sale-stat-icon primary"><i class="fas fa-file-invoice"></i></div>
            <div>
                <div class="sale-stat-val" id="statTotalCount">{{ number_format($stats['total_count'] ?? 0) }}</div>
                <div class="sale-stat-lbl">Total Invoices</div>
            </div>
        </div>
        <div class="sale-stat-card accent-success">
            <div class="sale-stat-icon success"><i class="fas fa-coins"></i></div>
            <div>
                <div class="sale-stat-val text-success" id="statTotalNet">Rs. {{ number_format($stats['total_net'] ?? 0, 2) }}</div>
                <div class="sale-stat-lbl">Total Net Revenue</div>
            </div>
        </div>
        <div class="sale-stat-card accent-warning">
            <div class="sale-stat-icon warning"><i class="fas fa-tags"></i></div>
            <div>
                <div class="sale-stat-val" style="color: #d97706;" id="statTotalDiscount">Rs. {{ number_format($stats['total_discount'] ?? 0, 2) }}</div>
                <div class="sale-stat-lbl">Discounts Given</div>
            </div>
        </div>
        <div class="sale-stat-card accent-info">
            <div class="sale-stat-icon info"><i class="fas fa-check-circle"></i></div>
            <div>
                <div class="sale-stat-val" style="color: #0284c7;" id="statStatusCounts">
                    {{ $stats['posted_count'] ?? 0 }} <span class="font-weight-normal text-muted" style="font-size: 0.85rem;">/ {{ $stats['booked_count'] ?? 0 }}</span>
                </div>
                <div class="sale-stat-lbl">Posted / Booked</div>
            </div>
        </div>
    </div>

    {{-- Segmented AJAX Status Tabs --}}
    @php
        $activeStatus = request('status', 'all') ?: 'all';
        $tabs = $tabCounts ?? [
            'all' => $stats['total_count'] ?? 0,
            'posted' => $stats['posted_count'] ?? 0,
            'draft' => $stats['draft_count'] ?? 0,
            'booked' => $stats['booked_count'] ?? 0,
            'quotation' => $stats['quotation_count'] ?? 0,
            'returned' => $stats['returned_count'] ?? 0,
        ];
    @endphp
    <div class="sales-status-tabs" id="salesStatusTabs">
        <button type="button" class="sale-tab-btn {{ $activeStatus === 'all' ? 'is-active' : '' }}" data-status="all">
            All <span class="sale-tab-cnt" id="tabCntAll">{{ $tabs['all'] ?? 0 }}</span>
        </button>
        <button type="button" class="sale-tab-btn {{ $activeStatus === 'posted' ? 'is-active' : '' }}" data-status="posted">
            Posted <span class="sale-tab-cnt" id="tabCntPosted">{{ $tabs['posted'] ?? 0 }}</span>
        </button>
        <button type="button" class="sale-tab-btn {{ $activeStatus === 'draft' ? 'is-active' : '' }}" data-status="draft">
            Draft <span class="sale-tab-cnt" id="tabCntDraft">{{ $tabs['draft'] ?? 0 }}</span>
        </button>
        <button type="button" class="sale-tab-btn {{ $activeStatus === 'booked' ? 'is-active' : '' }}" data-status="booked">
            Booked <span class="sale-tab-cnt" id="tabCntBooked">{{ $tabs['booked'] ?? 0 }}</span>
        </button>
        <button type="button" class="sale-tab-btn {{ $activeStatus === 'quotation' ? 'is-active' : '' }}" data-status="quotation">
            Quotation <span class="sale-tab-cnt" id="tabCntQuotation">{{ $tabs['quotation'] ?? 0 }}</span>
        </button>
        <button type="button" class="sale-tab-btn {{ $activeStatus === 'returned' ? 'is-active' : '' }}" data-status="returned">
            Returned <span class="sale-tab-cnt" id="tabCntReturned">{{ $tabs['returned'] ?? 0 }}</span>
        </button>
    </div>

    {{-- Clean AJAX Filter Bar --}}
    <div class="sale-filter-bar">
        <form id="filterForm" class="row align-items-end" autocomplete="off" onsubmit="return false;">
            <input type="hidden" name="status" id="filter_status" value="{{ $activeStatus }}">
            <div class="col-6 col-md-2 mb-2 mb-md-0">
                <label>Quick Range</label>
                <select id="quick_filter" class="form-control s-ctrl">
                    <option value="custom">Custom Range</option>
                    <option value="daily">Daily (Today)</option>
                    <option value="weekly">Weekly (This Week)</option>
                    <option value="monthly">Monthly (This Month)</option>
                    <option value="yearly">Yearly (This Year)</option>
                </select>
            </div>
            <div class="col-6 col-md-2 mb-2 mb-md-0">
                <label>From Date</label>
                <input type="text" class="form-control s-ctrl datepicker-custom bg-white" name="from_date" id="filter_from_date" placeholder="dd/mm/yyyy">
            </div>
            <div class="col-6 col-md-2 mb-2 mb-md-0">
                <label>To Date</label>
                <input type="text" class="form-control s-ctrl datepicker-custom bg-white" name="to_date" id="filter_to_date" placeholder="dd/mm/yyyy">
            </div>
            <div class="col-6 col-md-2 mb-2 mb-md-0">
                <label>Invoice / Bill #</label>
                <input type="text" class="form-control s-ctrl" name="bill_no" id="filter_bill_no" value="{{ request('bill_no') ?? request('invoice_no') }}" placeholder="Inv # or Ref...">
            </div>
            <div class="col-6 col-md-1 mb-2 mb-md-0">
                <label>M.Bill</label>
                <input type="text" class="form-control s-ctrl" name="reference" id="filter_reference" placeholder="Ref...">
            </div>
            <div class="col-6 col-md-2 mb-2 mb-md-0">
                <label>Customer</label>
                <select class="form-control s-ctrl select2-customer" name="customer_id" id="filter_customer_id" style="width: 100%;">
                    <option value="">All Customers</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->customer_name }} {{ $c->mobile ? '(' . $c->mobile . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-1 d-flex justify-content-end" style="gap: 5px;">
                <button type="button" class="btn btn-primary btn-sm px-2 flex-grow-1" id="btnSearch" title="Apply Filters" style="height: 35px; border-radius: 8px; font-weight: 600;">
                    <i class="fas fa-search"></i>
                </button>
                <button type="button" class="btn btn-light border btn-sm px-2" id="btnReset" title="Reset Filters" style="height: 35px; border-radius: 8px;">
                    <i class="fas fa-undo text-secondary"></i>
                </button>
            </div>
        </form>
    </div>

    {{-- Unified ERP Table Card --}}
    <div class="sale-card">
        <div class="sale-table-wrap" id="saleTableWrap">
            <div class="s-table-scroll">
                <table id="sales-table" class="table table-hover sale-datanew">
                    <thead>
                        <tr>
                            <th class="pl-3">Invoice / Status</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Gross</th>
                            <th class="text-right">Discount</th>
                            <th class="text-right">Net Total</th>
                            <th>Date</th>
                            <th class="pr-3 text-right" style="width: 110px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="salesTableBody">
                        @include('admin_panel.sale.partials.sales_table_body')
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@section('js')
<script>
    $(document).ready(function() {
        if ($('.select2-customer').length > 0) {
            $('.select2-customer').select2({
                placeholder: "All Customers",
                allowClear: true,
                width: '100%'
            });
        }

        let currentPageLength = 15;
        let filterXhr = null;
        let liveTimer = null;

        function initDataTable() {
            const $table = $('#sales-table');
            try {
                if ($.fn.DataTable && $.fn.DataTable.isDataTable($table)) {
                    $table.DataTable().destroy();
                }
                const hasDataRows = $table.find('tbody tr:not(.empty-row)').length > 0;
                if ($.fn.DataTable && hasDataRows) {
                    $table.DataTable({
                        "pageLength": currentPageLength,
                        "lengthMenu": [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
                        "order": [],
                        "language": {
                            "search": "",
                            "searchPlaceholder": "Quick filter table..."
                        },
                        "dom": "<'s-dt-top'lf><'s-table-scroll'tr><'s-dt-bottom'ip>",
                    });
                    $table.off('length.dt.saleLen').on('length.dt.saleLen', function(e, settings, len) {
                        currentPageLength = len;
                    });
                }
            } catch (e) {
                console.error("DataTable initialization error:", e);
            }
        }

        initDataTable();

        function applySalesFilter() {
            if (filterXhr && filterXhr.readyState !== 4) {
                filterXhr.abort();
            }

            const $btn = $('#btnSearch');
            const origHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            $('#saleTableWrap').addClass('is-loading');

            const formData = $('#filterForm').serialize();

            filterXhr = $.ajax({
                url: '{{ route("sale.index", [], false) }}',
                method: 'GET',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    $btn.prop('disabled', false).html(origHtml);
                    $('#saleTableWrap').removeClass('is-loading');

                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('#sales-table')) {
                        $('#sales-table').DataTable().destroy();
                    }

                    $('#salesTableBody').html(response.html || '');

                    if (response.stats) {
                        $('#statTotalCount').text(Number(response.stats.total_count || 0).toLocaleString());
                        $('#statTotalNet').text('Rs. ' + Number(response.stats.total_net || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                        $('#statTotalDiscount').text('Rs. ' + Number(response.stats.total_discount || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                        $('#statStatusCounts').html((response.stats.posted_count || 0) + ' <span class="font-weight-normal text-muted" style="font-size:0.85rem;">/ ' + (response.stats.booked_count || 0) + '</span>');
                    }

                    if (response.tab_counts) {
                        $('#tabCntAll').text(response.tab_counts.all ?? 0);
                        $('#tabCntPosted').text(response.tab_counts.posted ?? 0);
                        $('#tabCntDraft').text(response.tab_counts.draft ?? 0);
                        $('#tabCntBooked').text(response.tab_counts.booked ?? 0);
                        $('#tabCntQuotation').text(response.tab_counts.quotation ?? 0);
                        $('#tabCntReturned').text(response.tab_counts.returned ?? 0);
                    }

                    initDataTable();
                },
                error: function(xhr, status) {
                    $btn.prop('disabled', false).html(origHtml);
                    $('#saleTableWrap').removeClass('is-loading');
                    if (status === 'abort') return;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Error', 'Failed to retrieve filtered list.', 'error');
                    }
                }
            });
        }

        // Segmented Status Tabs click -> AJAX filter + URL sync
        $(document).on('click', '.sale-tab-btn', function() {
            const st = $(this).data('status') || 'all';
            $('.sale-tab-btn').removeClass('is-active');
            $(this).addClass('is-active');
            $('#filter_status').val(st);

            try {
                const urlParams = new URLSearchParams(window.location.search);
                if (st === 'all') urlParams.delete('status');
                else urlParams.set('status', st);
                const qs = urlParams.toString();
                window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
            } catch (e) {}

            applySalesFilter();
        });

        // Quick Range Logic
        $(document).on('change', '#quick_filter', function() {
            let val = $(this).val();
            if (val === 'custom') return;

            let today = new Date();
            let start = new Date();
            let end = new Date();

            if (val === 'weekly') {
                let day = today.getDay();
                let diff = today.getDate() - day + (day === 0 ? -6 : 1);
                start = new Date(today.setDate(diff));
            } else if (val === 'monthly') {
                start = new Date(today.getFullYear(), today.getMonth(), 1);
            } else if (val === 'yearly') {
                start = new Date(today.getFullYear(), 0, 1);
            }

            let fmt = function(d) {
                return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            };

            let pickerFrom = document.getElementById('filter_from_date')?._flatpickr;
            let pickerTo = document.getElementById('filter_to_date')?._flatpickr;

            if (pickerFrom) pickerFrom.setDate(fmt(start), true);
            else $('#filter_from_date').val(fmt(start));

            if (pickerTo) pickerTo.setDate(fmt(end), true);
            else $('#filter_to_date').val(fmt(end));

            applySalesFilter();
        });

        // Live debounced search on text inputs & instant on customer change
        $('#filter_bill_no, #filter_reference').on('input', function() {
            clearTimeout(liveTimer);
            liveTimer = setTimeout(applySalesFilter, 260);
        });
        $('#filter_customer_id, #filter_from_date, #filter_to_date').on('change', function() {
            clearTimeout(liveTimer);
            liveTimer = setTimeout(applySalesFilter, 120);
        });
        $('#btnSearch').on('click', function(e) {
            e.preventDefault();
            applySalesFilter();
        });

        // Reset Filters
        $('#btnReset').on('click', function(e) {
            e.preventDefault();
            $('#filter_from_date').val('');
            $('#filter_to_date').val('');
            $('#filter_bill_no').val('');
            $('#filter_reference').val('');
            $('#quick_filter').val('custom');

            if ($('.select2-customer').length > 0) {
                $('.select2-customer').val('').trigger('change.select2');
            }

            let fromElem = document.getElementById('filter_from_date');
            let toElem = document.getElementById('filter_to_date');
            if (fromElem && fromElem._flatpickr) fromElem._flatpickr.clear();
            if (toElem && toElem._flatpickr) toElem._flatpickr.clear();
            $('.sale-filter-bar .datepicker-custom').val('');

            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#sales-table')) {
                $('#sales-table').DataTable().search('');
            }

            applySalesFilter();
        });

        // Confirm Booking / Convert to Sale Action
        $(document).on('click', '.confirm-booking-btn', function(e) {
            e.preventDefault();
            let form = $(this).closest("form");
            Swal.fire({
                title: "Confirm to Post?",
                text: "This will convert the sale to Posted status. Stock will be deducted and ledger will be updated.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#059669",
                cancelButtonColor: "#64748b",
                confirmButtonText: "Yes, Confirm it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });

        // Delete Sale Invoice Action with Safety Checks
        $(document).on('click', '.btn-delete-sale', function(e) {
            e.preventDefault();
            let btn = $(this);
            let saleId = btn.data('id');
            let invoiceNo = btn.data('invoice') || ('#' + saleId);
            let isQuotation = btn.data('is-quotation') == '1';
            let deleteUrl = '/sales/' + saleId;

            if ($('#viewSaleModal').hasClass('show')) {
                $('#viewSaleModal').modal('hide');
            }

            Swal.fire({
                title: 'Checking Invoice...',
                text: 'Checking linked vouchers, ledger and stock status...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.ajax({
                url: '/sales/' + saleId + '/check-delete',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (!res.can_delete) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Cannot Delete Invoice',
                            html: '<div class="text-left">' + (res.message || 'This invoice cannot be deleted.') + '</div>',
                            confirmButtonColor: '#3085d6'
                        });
                        return;
                    }

                    let warningHtml = '';
                    if (res.has_linked_payments) {
                        warningHtml = '<div class="alert alert-warning text-left mb-3" style="font-size: 13px;">' +
                            '<strong class="text-dark"><i class="fas fa-exclamation-triangle text-warning mr-1"></i> Linked Payment Warning:</strong><br>' +
                            res.payment_warning + '</div>';
                    }

                    let isPostedOrReturned = (res.sale_status === 'posted' || res.sale_status === 'returned');
                    let detailsList = '';
                    if (isPostedOrReturned) {
                        detailsList = '<div class="alert alert-danger text-left mb-2 py-2 px-3" style="font-size: 12px; line-height: 1.5;">' +
                            '<strong>Safety Reversal Actions:</strong>' +
                            '<ul class="mb-0 pl-3 mt-1">' +
                            '<li><strong>Stock Inventory:</strong> Sold quantities will be restored back to warehouse &amp; batches.</li>' +
                            '<li><strong>Customer Ledger:</strong> Sale debit and auto-receipt will be removed, and running balance recalculated.</li>' +
                            '<li><strong>Accounting:</strong> Journal entries will be reversed.</li>' +
                            '</ul></div>';
                    }

                    let confirmHtml = warningHtml + detailsList +
                        '<p class="mb-0 mt-2">Are you sure you want to permanently delete <strong>' + invoiceNo + '</strong>?</p>' +
                        '<small class="text-danger">This action cannot be undone!</small>';

                    Swal.fire({
                        title: 'Delete ' + (isQuotation ? 'Quotation' : 'Sale Invoice') + '?',
                        html: confirmHtml,
                        icon: res.has_linked_payments ? 'warning' : 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: '<i class="fas fa-trash-alt mr-1"></i> Yes, Delete it!',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Swal.fire({
                                title: 'Deleting Invoice...',
                                text: 'Reversing stock, customer ledger, and journal entries...',
                                allowOutsideClick: false,
                                didOpen: () => { Swal.showLoading(); }
                            });

                            $.ajax({
                                url: deleteUrl,
                                type: 'POST',
                                data: {
                                    _method: 'DELETE',
                                    _token: $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}'
                                },
                                dataType: 'json',
                                success: function(delRes) {
                                    if (delRes.success) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Deleted Successfully!',
                                            text: delRes.message || 'Invoice has been deleted.',
                                            timer: 1800,
                                            showConfirmButton: false
                                        }).then(() => { location.reload(); });
                                    } else {
                                        Swal.fire('Delete Failed', delRes.message || 'Could not delete invoice.', 'error');
                                    }
                                },
                                error: function(xhr) {
                                    let msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Server error occurred while deleting invoice.';
                                    Swal.fire({ icon: 'error', title: 'Error', html: '<div class="text-left">' + msg + '</div>' });
                                }
                            });
                        }
                    });
                },
                error: function(xhr) {
                    let msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to verify invoice status with server.';
                    Swal.fire('Verification Error', msg, 'error');
                }
            });
        });

        // View Sale Modal AJAX Handler
        $(document).on('click', '.btn-view-sale-modal', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const saleId = $(this).data('id');
            const $modal = $('#viewSaleModal');
            const $modalBody = $('#viewSaleModalBody');

            $('#viewSaleModalTitle').text('Loading Details...');
            $('#viewSaleModalSubtitle').text('Sale ID #' + saleId);
            $('#viewSaleStatusBadge').html('');
            $modalBody.html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="text-muted mt-2 small">Fetching sale details &amp; taxes...</p></div>');
            $modal.modal('show');

            $.ajax({
                url: '/sales/' + saleId + '/details-modal',
                method: 'GET',
                success: function(res) {
                    if (!res.status) {
                        $modalBody.html('<div class="alert alert-danger">Failed to load details.</div>');
                        return;
                    }

                    const sale = res.sale;
                    const items = res.items || [];
                    const stats = res.stats || {};

                    const isQuotation = sale.sale_status === 'quotation';
                    const isBooked = sale.sale_status === 'booked';
                    const isReturned = sale.sale_status === 'returned';

                    let docTitle = isQuotation ? 'Quotation #' + (sale.invoice_no || sale.id) : (isBooked ? 'Booking #' + (sale.invoice_no || sale.id) : 'Sale Invoice #' + sale.invoice_no);
                    $('#viewSaleModalTitle').text(docTitle);
                    $('#viewSaleModalSubtitle').text('Date: ' + sale.created_at_formatted + (sale.reference ? ' | Ref: ' + sale.reference : ''));

                    let statusHtml = '<span class="badge badge-secondary px-2 py-1">Draft</span>';
                    if (sale.sale_status === 'posted') statusHtml = '<span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i>Posted</span>';
                    else if (isBooked) statusHtml = '<span class="badge badge-info text-white px-2 py-1"><i class="fas fa-bookmark mr-1"></i>Booked</span>';
                    else if (isQuotation) statusHtml = '<span class="badge badge-primary text-white px-2 py-1"><i class="fas fa-file-alt mr-1"></i>Quotation</span>';
                    else if (isReturned) statusHtml = '<span class="badge badge-danger px-2 py-1"><i class="fas fa-undo mr-1"></i>Returned</span>';
                    $('#viewSaleStatusBadge').html(statusHtml);

                    if (isQuotation) {
                        $('#viewSaleModalIcon').attr('class', 'fas fa-file-alt text-white');
                        $('#modalConfirmSaleForm').show().attr('action', '/sales/' + sale.id + '/confirm');
                        $('#modalBtnConvertToSale').html('<i class="fas fa-check-circle mr-1"></i> Convert to Sale');
                        $('#modalBtnPrintInvoice').show().attr('href', '/sales/' + sale.id + '/invoice').html('<i class="fas fa-print mr-1"></i> Print (Simple)');
                        $('#modalBtnPrintLetterhead').show().attr('href', '/sales/' + sale.id + '/invoice?print=letterhead').html('<i class="fas fa-file-alt mr-1"></i> Print (Letterhead)');
                        $('#modalBtnPrintDC').hide();
                        $('#modalBtnPrintReceipt').hide();
                        $('#modalBtnEditSale').attr('href', '/sales/' + sale.id + '/edit?type=quotation');
                    } else if (isBooked) {
                        $('#viewSaleModalIcon').attr('class', 'fas fa-bookmark text-white');
                        $('#modalConfirmSaleForm').show().attr('action', '/sales/' + sale.id + '/confirm');
                        $('#modalBtnConvertToSale').html('<i class="fas fa-check-circle mr-1"></i> Confirm Booking');
                        $('#modalBtnPrintInvoice').show().attr('href', '/sales/' + sale.id + '/invoice').html('<i class="fas fa-print mr-1"></i> Print Booking');
                        $('#modalBtnPrintLetterhead').show().attr('href', '/sales/' + sale.id + '/invoice?print=letterhead').html('<i class="fas fa-file-alt mr-1"></i> Letterhead');
                        $('#modalBtnPrintDC').hide();
                        $('#modalBtnPrintReceipt').show().attr('href', '/sales/' + sale.id + '/recepit');
                        $('#modalBtnEditSale').attr('href', '/sales/' + sale.id + '/edit');
                    } else {
                        $('#viewSaleModalIcon').attr('class', 'fas fa-file-invoice text-white');
                        $('#modalConfirmSaleForm').hide();
                        $('#modalBtnPrintInvoice').show().attr('href', '/sales/' + sale.id + '/invoice').html('<i class="fas fa-print mr-1"></i> Print (Simple)');
                        $('#modalBtnPrintLetterhead').show().attr('href', '/sales/' + sale.id + '/invoice?print=letterhead').html('<i class="fas fa-file-alt mr-1"></i> Print (Letterhead)');
                        $('#modalBtnPrintDC').show().attr('href', '/sales/' + sale.id + '/dc');
                        $('#modalBtnPrintReceipt').show().attr('href', '/sales/' + sale.id + '/recepit');
                        $('#modalBtnEditSale').attr('href', '/sales/' + sale.id + '/edit');
                    }

                    $('#modalBtnDeleteSale').data('id', sale.id).data('invoice', sale.invoice_no || ('#' + sale.id)).data('is-quotation', isQuotation ? 1 : 0);

                    let itemsRowsHtml = '';
                    items.forEach((item, idx) => {
                        let title = item.item_name || 'Item';
                        if (item.variant_name && item.variant_name.toLowerCase() !== title.toLowerCase()) {
                            title += ' — ' + item.variant_name;
                        }
                        let qty = item.qty_box || item.qty || item.total_pieces || 0;
                        let price = item.price || 0;
                        let gross = item.gross_amount > 0 ? item.gross_amount : (qty * price);
                        let discAmt = item.discount_amount || 0;
                        let exclGst = item.exclusive_gst_amount || 0;
                        let salesTax = item.sales_tax_amount || 0;
                        let furtherTax = item.further_tax_amount || 0;
                        let net = item.total || 0;

                        itemsRowsHtml += `
                            <tr>
                                <td class="text-center font-weight-bold">${idx + 1}</td>
                                <td><div class="font-weight-bold text-dark" style="font-size:12px;">${title}</div></td>
                                <td class="text-center font-weight-bold">${qty} ${item.variant_unit || 'Pcs'}</td>
                                <td class="text-right">Rs. ${Number(price).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                <td class="text-right">Rs. ${Number(gross).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                <td class="text-right text-danger">Rs. ${Number(discAmt).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                <td class="text-right">Rs. ${Number(exclGst).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                <td class="text-right text-primary">Rs. ${Number(salesTax).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                <td class="text-right text-warning">Rs. ${Number(furtherTax).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                                <td class="text-right font-weight-bold text-success">Rs. ${Number(net).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                            </tr>
                        `;
                    });

                    const summaryHeading = isQuotation ? 'Quotation Summary' : 'Invoice Summary';
                    const itemsHeading = isQuotation ? 'Quotation Items & Pricing' : 'Sale Items & Tax Breakdown';
                    const docNumberLabel = isQuotation ? 'Quotation No:' : 'Invoice No:';
                    const hasMobile = sale.customer_mobile && sale.customer_mobile !== '—' && sale.customer_mobile !== '-';
                    const hasAddress = sale.customer_address && sale.customer_address !== '—' && sale.customer_address !== '-';

                    const bodyHtml = `
                        <div class="row mb-3">
                            <div class="col-md-6 mb-2 mb-md-0">
                                <div class="card border p-3 bg-white h-100 shadow-sm" style="border-radius:10px;">
                                    <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-2">
                                        <span class="text-uppercase text-muted font-weight-bold" style="font-size:10.5px;">
                                            <i class="fas fa-user-circle text-primary mr-1"></i> Customer Information
                                        </span>
                                        ${sale.customer_code ? `<span class="badge badge-light border text-dark px-2 py-0" style="font-size:10px;">${sale.customer_code}</span>` : ''}
                                    </div>
                                    <div class="font-weight-bold text-dark mb-1" style="font-size:14px;">${sale.customer_name}</div>
                                    ${hasMobile ? `<div class="text-muted small mb-1" style="font-size:11.5px;"><i class="fas fa-phone-alt mr-1 text-primary"></i> ${sale.customer_mobile}</div>` : ''}
                                    ${hasAddress ? `<div class="text-muted small text-truncate" style="font-size:11.5px;" title="${sale.customer_address}"><i class="fas fa-map-marker-alt mr-1 text-danger"></i> ${sale.customer_address}</div>` : ''}
                                    ${!hasMobile && !hasAddress ? `<div class="text-muted small font-italic" style="font-size:11px;">Walk-in / No contact details specified</div>` : ''}
                                    ${sale.order_booker_name || sale.sales_officer_name ? `<div class="text-primary small mt-2 pt-1 border-top" style="font-size:11px;"><i class="fas fa-user-edit mr-1"></i> Booker / S.R: <strong>${sale.order_booker_name || sale.sales_officer_name}</strong></div>` : ''}
                                    ${sale.salesman_name ? `<div class="text-secondary small mt-1" style="font-size:11px;"><i class="fas fa-truck mr-1 text-info"></i> Salesman: <strong>${sale.salesman_name}</strong></div>` : ''}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card border p-3 bg-white h-100 shadow-sm" style="border-radius:10px;">
                                    <div class="text-uppercase text-muted font-weight-bold border-bottom pb-2 mb-2" style="font-size:10.5px;">
                                        <i class="fas fa-file-invoice text-info mr-1"></i> ${summaryHeading}
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:12px;">
                                        <span class="text-muted">${docNumberLabel}</span>
                                        <strong class="text-primary" style="font-size:13px;">${sale.invoice_no}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:12px;">
                                        <span class="text-muted">Date:</span>
                                        <span class="text-dark">${sale.created_at_formatted}</span>
                                    </div>
                                    ${sale.po_no ? `<div class="d-flex justify-content-between align-items-center mb-1" style="font-size:12px;"><span class="text-muted">PO # (Mail):</span><strong class="text-success">${sale.po_no} ${sale.po_date ? `(${sale.po_date})` : ''}</strong></div>` : ''}
                                    ${sale.reference ? `<div class="d-flex justify-content-between align-items-center" style="font-size:12px;"><span class="text-muted">Reference:</span><strong class="text-dark">${sale.reference}</strong></div>` : ''}
                                </div>
                            </div>
                        </div>

                        <div class="card border mb-3 bg-white shadow-sm overflow-hidden" style="border-radius:10px;">
                            <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size:12px;"><i class="fas fa-list mr-1 text-primary"></i> ${itemsHeading}</h6>
                                <span class="badge badge-light border text-dark px-2 py-1" style="font-size:10px;">${items.length} Item(s)</span>
                            </div>
                            <div class="table-responsive mb-0" style="max-height: 240px; overflow-y: auto;">
                                <table class="table table-sm table-hover mb-0" style="font-size:11px;">
                                    <thead class="bg-light text-uppercase font-weight-bold" style="font-size:10px;">
                                        <tr>
                                            <th class="text-center py-2" style="width:35px;">#</th>
                                            <th class="py-2">Description</th>
                                            <th class="text-center py-2" style="width:75px;">Qty</th>
                                            <th class="text-right py-2" style="width:85px;">Rate</th>
                                            <th class="text-right py-2" style="width:90px;">Gross</th>
                                            <th class="text-right py-2" style="width:75px;">Disc</th>
                                            <th class="text-right py-2" style="width:85px;">Excl GST</th>
                                            <th class="text-right py-2" style="width:85px;">Sales Tax</th>
                                            <th class="text-right py-2" style="width:80px;">Further Tax</th>
                                            <th class="text-right py-2" style="width:105px;">Net Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>${itemsRowsHtml || '<tr><td colspan="10" class="text-center text-muted py-4">No items found</td></tr>'}</tbody>
                                </table>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-2 mb-md-0">
                                <div class="card border p-3 bg-white h-100 shadow-sm d-flex flex-column justify-content-between" style="border-radius:10px;">
                                    <div>
                                        <div class="text-uppercase text-muted font-weight-bold border-bottom pb-1 mb-2" style="font-size:10.5px;">
                                            <i class="fas ${isQuotation ? 'fa-file-alt text-primary' : 'fa-clipboard-check text-success'} mr-1"></i> ${isQuotation ? 'Quotation Information' : 'Terms & Remarks'}
                                        </div>
                                        ${isQuotation ? `
                                            <div class="alert alert-light border p-2 mb-2 small text-muted" style="font-size: 11px; background: #f8fafc;">
                                                <i class="fas fa-info-circle text-primary mr-1"></i> <strong>Non-Posting Document:</strong>
                                                Click <strong>"Convert to Sale"</strong> below when ready to finalize.
                                            </div>
                                        ` : `
                                            <div class="text-muted small" style="font-size: 11.5px;">
                                                ${sale.return_note ? `<p class="mb-1"><strong>Note:</strong> ${sale.return_note}</p>` : ''}
                                                ${sale.reference ? `<p class="mb-1"><strong>Reference:</strong> ${sale.reference}</p>` : ''}
                                                <p class="mb-0 text-muted">Official system sales transaction document.</p>
                                            </div>
                                        `}
                                    </div>
                                    <div class="text-muted small font-italic mt-2 pt-2 border-top" style="font-size: 10.5px;">
                                        <i class="fas fa-clock mr-1"></i> Record Date: ${sale.created_at_formatted}
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card border p-3 bg-white h-100 shadow-sm" style="border-radius:10px;">
                                    <div class="text-uppercase text-muted font-weight-bold border-bottom pb-1 mb-2" style="font-size:10.5px;">
                                        <i class="fas fa-calculator mr-1 text-success"></i> Financial Summary
                                    </div>
                                    <div class="d-flex justify-content-between py-1 border-bottom" style="font-size:11.5px;">
                                        <span class="text-muted">Gross Total:</span>
                                        <span class="font-weight-bold">Rs. ${Number(stats.sum_gross || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
                                    </div>
                                    ${stats.sum_disc > 0 ? `<div class="d-flex justify-content-between py-1 border-bottom" style="font-size:11.5px;"><span class="text-muted">Item Discount:</span><span class="text-danger">Rs. ${Number(stats.sum_disc || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span></div>` : ''}
                                    ${sale.total_extradiscount > 0 ? `<div class="d-flex justify-content-between py-1 border-bottom" style="font-size:11.5px;"><span class="text-muted">Extra Discount:</span><span class="text-danger">Rs. ${Number(sale.total_extradiscount).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span></div>` : ''}
                                    <div class="d-flex justify-content-between py-1 border-bottom" style="font-size:11.5px;">
                                        <span class="text-muted">Excl. GST Amount:</span>
                                        <span>Rs. ${Number(stats.sum_excl_gst || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
                                    </div>
                                    ${stats.sum_sales_tax > 0 ? `<div class="d-flex justify-content-between py-1 border-bottom" style="font-size:11.5px;"><span class="text-muted">Sales Tax:</span><span class="text-primary">Rs. ${Number(stats.sum_sales_tax || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span></div>` : ''}
                                    ${stats.sum_further_tax > 0 ? `<div class="d-flex justify-content-between py-1 border-bottom" style="font-size:11.5px;"><span class="text-muted">Further Tax:</span><span class="text-warning">Rs. ${Number(stats.sum_further_tax || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span></div>` : ''}
                                    <div class="d-flex justify-content-between align-items-center py-2 mt-2 rounded px-2" style="background-color: #ecfdf5; border: 1px solid #a7f3d0;">
                                        <strong class="text-success" style="font-size:12.5px;">${isQuotation ? 'Quotation Net Total:' : 'Grand Net Total:'}</strong>
                                        <strong class="text-success" style="font-size:15px;">Rs. ${Number(sale.total_net || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    $modalBody.html(bodyHtml);
                },
                error: function() {
                    $modalBody.html('<div class="alert alert-danger text-center my-4">Failed to load sale details. Please try again.</div>');
                }
            });
        });

        // Click any sale row (outside inputs/buttons/links) to open its invoice
        $(document).on('click', '.sale-row-clickable', function(e) {
            if ($(e.target).closest('input, a, button, .dropdown, .btn, label').length) {
                return;
            }
            const url = $(this).data('invoice-url');
            if (url) {
                window.location.href = url;
            }
        });
    });
</script>

<!-- Executive Sale Details Modal -->
<div class="modal fade" id="viewSaleModal" tabindex="-1" aria-labelledby="viewSaleModalLabel" aria-hidden="true" style="z-index: 1080;">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header text-white py-2 px-3 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #0f172a, #1e293b); border-bottom: 1px solid #334155;">
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <div class="p-2 bg-primary rounded text-white">
                        <i class="fas fa-file-alt" id="viewSaleModalIcon"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0 text-white" id="viewSaleModalTitle">Sale Invoice Details</h5>
                        <small class="text-white-50" id="viewSaleModalSubtitle">Invoice No: -</small>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <span id="viewSaleStatusBadge"></span>
                    <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="background: none; border: none; font-size: 1.5rem; opacity: 0.85;"><span aria-hidden="true">&times;</span></button>
                </div>
            </div>
            <div class="modal-body p-3 bg-light" id="viewSaleModalBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="text-muted mt-2 small">Loading sale details...</p>
                </div>
            </div>
            <div class="modal-footer bg-white py-2 px-3 border-top d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <form id="modalConfirmSaleForm" method="POST" action="" class="d-inline mb-0" style="display: none;">
                        @csrf
                        <button type="submit" class="btn btn-success font-weight-bold px-3 btn-sm confirm-booking-btn" id="modalBtnConvertToSale">
                            <i class="fas fa-check-circle mr-1"></i> Convert to Sale
                        </button>
                    </form>
                    <a href="#" id="modalBtnPrintInvoice" target="_blank" class="btn btn-primary font-weight-bold px-3 btn-sm">
                        <i class="fas fa-print mr-1"></i> Print (Simple)
                    </a>
                    <a href="#" id="modalBtnPrintLetterhead" target="_blank" class="btn btn-outline-primary font-weight-bold px-3 btn-sm" title="Print on Pre-Printed Letterhead">
                        <i class="fas fa-file-alt mr-1"></i> Print (Letterhead)
                    </a>
                    <a href="#" id="modalBtnPrintDC" target="_blank" class="btn btn-warning font-weight-bold px-3 btn-sm text-dark">
                        <i class="fas fa-shipping-fast mr-1"></i> DC
                    </a>
                    <a href="#" id="modalBtnPrintReceipt" target="_blank" class="btn btn-success font-weight-bold px-3 btn-sm">
                        <i class="fas fa-receipt mr-1"></i> Receipt
                    </a>
                    <a href="#" id="modalBtnEditSale" class="btn btn-outline-secondary font-weight-bold px-3 btn-sm">
                        <i class="fas fa-edit mr-1"></i> Edit
                    </a>
                    @can('sales.delete')
                        <button type="button" id="modalBtnDeleteSale" class="btn btn-outline-danger font-weight-bold px-3 btn-sm btn-delete-sale" data-id="" data-invoice="">
                            <i class="fas fa-trash-alt mr-1"></i> Delete
                        </button>
                    @endcan
                </div>
                <button type="button" class="btn btn-secondary px-4 font-weight-bold btn-sm ml-auto" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@can('sales.create')
<!-- Import Sale (HTML / PDF) Modal -->
<div class="modal fade" id="importSaleModal" tabindex="-1" aria-labelledby="importSaleModalLabel" aria-hidden="true" style="z-index: 1085;">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header text-white py-2 px-3 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #065f46, #047857);">
                <div class="d-flex align-items-center" style="gap: 10px;">
                    <div class="p-2 rounded text-white" style="background: rgba(255,255,255,0.2);">
                        <i class="fas fa-file-import"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0 text-white" id="importSaleModalLabel">Import Sale from HTML / PDF</h5>
                        <small class="text-white-50">Upload invoice file, review missing items &amp; customers, and import</small>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="background: none; border: none; font-size: 1.5rem; opacity: 0.85;"><span aria-hidden="true">&times;</span></button>
            </div>

            <div class="modal-body p-3 bg-light">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body py-3">
                        <div class="row align-items-end">
                            <div class="col-md-5 mb-2 mb-md-0">
                                <label class="font-weight-bold small mb-1">Invoice File (.html, .htm, .pdf)</label>
                                <input type="file" id="importSaleFile" class="form-control form-control-sm" accept=".html,.htm,.pdf">
                            </div>
                            <div class="col-md-3 mb-2 mb-md-0">
                                <label class="font-weight-bold small mb-1">Save Status</label>
                                <select id="importSaleStatus" class="form-control form-control-sm s-ctrl">
                                    <option value="booked" selected>Booked (Draft / No Stock Check)</option>
                                    <option value="posted">Posted (Deduct Stock)</option>
                                </select>
                            </div>
                            @if(auth()->user() && auth()->user()->isSuperAdmin())
                            <div class="col-md-2 mb-2 mb-md-0">
                                <label class="font-weight-bold small mb-1">Branch</label>
                                <select id="importSaleBranchId" class="form-control form-control-sm s-ctrl">
                                    @foreach(\App\Models\Branch::orderBy('id')->get() as $br)
                                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <div class="col-md-2">
                                <button type="button" id="btnParseImportFile" class="btn btn-success btn-sm btn-block font-weight-bold" style="height: 35px;">
                                    <i class="fas fa-search mr-1"></i> Parse File
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="importSaleAlert" class="alert d-none mb-3"></div>
                <div id="importSaleLoading" class="text-center py-4 d-none">
                    <div class="spinner-border text-success" role="status"></div>
                    <p class="text-muted small mt-2 mb-0">Parsing file and matching items &amp; customers...</p>
                </div>

                <div id="importSalePreview" class="d-none">
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 px-1" style="gap: 8px;">
                        <div class="font-weight-bold text-dark" id="importSaleSummaryBanner"></div>
                        <div class="d-flex flex-wrap" style="gap: 4px;">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnCreateAllMissingItems">
                                <i class="fas fa-plus-circle mr-1"></i> Create All Missing Items
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm" id="btnCancelAllMissingItems">
                                <i class="fas fa-ban mr-1"></i> Cancel All Missing Items
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnCreateAllMissingCustomers">
                                <i class="fas fa-user-plus mr-1"></i> Create All Missing Customers
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm" id="btnCancelAllMissingCustomers">
                                <i class="fas fa-user-times mr-1"></i> Cancel All Missing Customers
                            </button>
                        </div>
                    </div>
                    <div id="importInvoicesContainer"></div>
                </div>
            </div>

            <div class="modal-footer bg-white py-2 px-3 border-top d-flex align-items-center justify-content-between">
                <small class="text-muted">Missing items marked <b>Create</b> will be added to Products; items marked <b>Cancel</b> will be skipped.</small>
                <div class="d-flex" style="gap: 8px;">
                    <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
                    <button type="button" id="btnCommitImportSales" class="btn btn-success btn-sm font-weight-bold px-4" disabled>
                        <i class="fas fa-check-circle mr-1"></i> Confirm &amp; Import Sales
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        let parsedInvoices = [];

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, function(m) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
            });
        }

        function showImportAlert(type, msg) {
            $('#importSaleAlert').removeClass('d-none alert-danger alert-success alert-warning alert-info').addClass('alert-' + type).html(msg);
        }

        function hideImportAlert() {
            $('#importSaleAlert').addClass('d-none').html('');
        }

        function renderParsedInvoices() {
            const container = $('#importInvoicesContainer');
            container.empty();

            if (!parsedInvoices.length) {
                $('#importSalePreview').addClass('d-none');
                $('#btnCommitImportSales').prop('disabled', true);
                return;
            }

            let totalMissingItems = 0, totalMissingCusts = 0, createMissingItems = 0, cancelMissingItems = 0, createMissingCusts = 0, cancelMissingCusts = 0;

            parsedInvoices.forEach(function(inv, invIdx) {
                if (inv.customer_status === 'missing') totalMissingCusts++;
                (inv.items || []).forEach(function(it) { if (it.product_status === 'missing') totalMissingItems++; });

                const cust = inv.customer || {};
                const meta = inv.meta || {};
                const summary = inv.summary || {};
                const custAction = inv.customer_action || (inv.customer_status === 'found' ? 'existing' : 'create');
                inv.customer_action = custAction;
                if (inv.customer_status === 'missing') {
                    if (custAction === 'create') createMissingCusts++;
                    else if (custAction === 'cancel') cancelMissingCusts++;
                }

                let custHtml = '';
                if (inv.customer_status === 'found') {
                    custHtml = `<span class="badge badge-success"><i class="fas fa-check mr-1"></i> Customer Found: ${esc(inv.matched_customer_name)} (${esc(inv.matched_customer_code || '-')})</span>`;
                } else {
                    custHtml = `
                        <div class="alert alert-warning py-2 px-3 mb-2 d-flex flex-wrap align-items-center justify-content-between" style="gap:8px;">
                            <div>
                                <strong><i class="fas fa-exclamation-triangle mr-1"></i> Customer not in system:</strong>
                                <span class="ml-1">${esc(cust.customer_name)}</span>
                                ${cust.customer_code ? `<span class="badge badge-dark ml-1">${esc(cust.customer_code)}</span>` : ''}
                                ${cust.filer_type ? `<span class="badge badge-info ml-1">${esc(cust.filer_type)}</span>` : ''}
                                <div class="small text-muted mt-1">Contact: ${esc(cust.mobile || '-')} | Address: ${esc(cust.address || '-')}</div>
                            </div>
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn ${custAction === 'create' ? 'btn-primary' : 'btn-outline-primary'} btn-cust-action" data-inv="${invIdx}" data-action="create"><i class="fas fa-user-plus mr-1"></i> Create</button>
                                <button type="button" class="btn ${custAction === 'cancel' ? 'btn-danger' : 'btn-outline-danger'} btn-cust-action" data-inv="${invIdx}" data-action="cancel"><i class="fas fa-times mr-1"></i> Cancel</button>
                            </div>
                        </div>`;
                }

                let rowsHtml = '';
                (inv.items || []).forEach(function(item, itemIdx) {
                    if (!item.action) item.action = item.product_status === 'found' ? 'existing' : 'create';
                    const isMissing = item.product_status === 'missing';
                    if (isMissing) {
                        if (item.action === 'create') createMissingItems++;
                        else if (item.action === 'cancel') cancelMissingItems++;
                    }
                    const rowCls = item.action === 'cancel' ? 'table-secondary text-muted' : (isMissing ? 'table-warning' : '');
                    const statusCell = !isMissing
                        ? `<span class="badge badge-success"><i class="fas fa-check mr-1"></i> Available</span>`
                        : `<div class="small font-weight-bold text-danger mb-1">Not in system</div>
                           <div class="btn-group btn-group-sm">
                               <button type="button" class="btn ${item.action === 'create' ? 'btn-primary' : 'btn-outline-primary'} btn-item-action" data-inv="${invIdx}" data-item="${itemIdx}" data-action="create"><i class="fas fa-plus mr-1"></i> Create</button>
                               <button type="button" class="btn ${item.action === 'cancel' ? 'btn-danger' : 'btn-outline-danger'} btn-item-action" data-inv="${invIdx}" data-item="${itemIdx}" data-action="cancel"><i class="fas fa-ban mr-1"></i> Cancel</button>
                           </div>`;

                    rowsHtml += `
                        <tr class="${rowCls}">
                            <td><code>${esc(item.item_code || '-')}</code></td>
                            <td><div class="font-weight-bold">${esc(item.item_name)}</div></td>
                            <td><small>${esc(item.hs_code || '-')}</small></td>
                            <td class="text-right">${Number(item.qty || 0)}</td>
                            <td class="text-right">${Number(item.trade_price || 0).toFixed(2)}</td>
                            <td class="text-right">${Number((item.sp_disc_amount || 0) + (item.reg_disc_amount || 0) + (item.trade_offer || 0)).toFixed(2)}</td>
                            <td class="text-right">${Number((item.sales_tax_amount || 0) + (item.further_tax_amount || 0)).toFixed(2)}</td>
                            <td class="text-right font-weight-bold">${Number(item.net_amount || 0).toFixed(2)}</td>
                            <td style="min-width: 185px;">${statusCell}</td>
                        </tr>`;
                });

                container.append(`
                    <div class="card border shadow-sm mb-3">
                        <div class="card-header bg-white py-2 px-3 d-flex flex-wrap align-items-center justify-content-between" style="gap:8px;">
                            <div>
                                <span class="font-weight-bold text-primary">Invoice #${esc(meta.invoice_no || ('INV-' + (invIdx + 1)))}</span>
                                ${inv.invoice_exists ? `<span class="badge badge-danger ml-1">Already Exists (-IMP)</span>` : ''}
                                <small class="text-muted ml-2">Date: ${esc(meta.invoice_date || '-')} | Route: ${esc(meta.route || '-')}</small>
                            </div>
                            <div class="d-flex align-items-center" style="gap:12px;">
                                <span class="font-weight-bold text-success">Net: Rs. ${Number(summary.net_invoice_amount || 0).toLocaleString()}</span>
                                <div class="form-check mb-0">
                                    <input class="form-check-input chk-skip-invoice" type="checkbox" id="skipInv_${invIdx}" data-inv="${invIdx}" ${inv.skip_invoice ? 'checked' : ''}>
                                    <label class="form-check-label small font-weight-bold" for="skipInv_${invIdx}">Skip</label>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-2">
                            <div class="mb-2 px-1">${custHtml}</div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Code</th><th>Item Name</th><th>HS Code</th>
                                            <th class="text-right">Qty</th><th class="text-right">Price</th>
                                            <th class="text-right">Discount</th><th class="text-right">Tax</th>
                                            <th class="text-right">Net</th><th>Status / Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>${rowsHtml}</tbody>
                                </table>
                            </div>
                        </div>
                    </div>`);
            });

            $('#importSaleSummaryBanner').html(
                `Parsed <b>${parsedInvoices.length}</b> invoice(s) | Missing Customers: <b class="text-warning">${totalMissingCusts}</b> | Missing Items: <b class="text-danger">${totalMissingItems}</b>`
            );

            $('#btnCreateAllMissingItems').prop('disabled', totalMissingItems === 0);
            $('#btnCancelAllMissingItems').prop('disabled', totalMissingItems === 0);
            $('#btnCreateAllMissingCustomers').prop('disabled', totalMissingCusts === 0);
            $('#btnCancelAllMissingCustomers').prop('disabled', totalMissingCusts === 0);

            $('#importSalePreview').removeClass('d-none');
            $('#btnCommitImportSales').prop('disabled', false);
        }

        function parseSelectedFile() {
            const fileInput = document.getElementById('importSaleFile');
            if (!fileInput.files || !fileInput.files.length) {
                showImportAlert('warning', 'Please select an .html or .pdf invoice file first.');
                return;
            }
            const formData = new FormData();
            formData.append('file', fileInput.files[0]);
            const branchSelect = document.getElementById('importSaleBranchId');
            if (branchSelect) formData.append('branch_id', branchSelect.value);

            hideImportAlert();
            $('#importSalePreview').addClass('d-none');
            $('#importSaleLoading').removeClass('d-none');
            $('#btnCommitImportSales').prop('disabled', true);

            $.ajax({
                url: "{{ route('sale.import.parse') }}",
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}' },
                success: function(res) {
                    $('#importSaleLoading').addClass('d-none');
                    if (!res.ok) {
                        showImportAlert('danger', esc(res.message || 'Failed to parse file.'));
                        return;
                    }
                    parsedInvoices = res.invoices || [];
                    renderParsedInvoices();
                },
                error: function(xhr) {
                    $('#importSaleLoading').addClass('d-none');
                    showImportAlert('danger', esc(xhr.responseJSON?.message || 'Error parsing file.'));
                }
            });
        }

        $(document).on('change', '#importSaleFile', function() { if (this.files && this.files.length) parseSelectedFile(); });
        $(document).on('click', '#btnParseImportFile', parseSelectedFile);
        $(document).on('click', '.btn-item-action', function() {
            const i = $(this).data('inv'), it = $(this).data('item'), act = $(this).data('action');
            if (parsedInvoices[i] && parsedInvoices[i].items[it]) {
                parsedInvoices[i].items[it].action = act;
                renderParsedInvoices();
            }
        });
        $(document).on('click', '.btn-cust-action', function() {
            const i = $(this).data('inv'), act = $(this).data('action');
            if (parsedInvoices[i]) {
                parsedInvoices[i].customer_action = act;
                renderParsedInvoices();
            }
        });
        $(document).on('change', '.chk-skip-invoice', function() {
            const i = $(this).data('inv');
            if (parsedInvoices[i]) parsedInvoices[i].skip_invoice = $(this).is(':checked');
        });
        $(document).on('click', '#btnCreateAllMissingItems', function() {
            parsedInvoices.forEach(inv => (inv.items || []).forEach(it => { if (it.product_status === 'missing') it.action = 'create'; }));
            renderParsedInvoices();
        });
        $(document).on('click', '#btnCancelAllMissingItems', function() {
            parsedInvoices.forEach(inv => (inv.items || []).forEach(it => { if (it.product_status === 'missing') it.action = 'cancel'; }));
            renderParsedInvoices();
        });
        $(document).on('click', '#btnCreateAllMissingCustomers', function() {
            parsedInvoices.forEach(inv => { if (inv.customer_status === 'missing') inv.customer_action = 'create'; });
            renderParsedInvoices();
        });
        $(document).on('click', '#btnCancelAllMissingCustomers', function() {
            parsedInvoices.forEach(inv => { if (inv.customer_status === 'missing') inv.customer_action = 'cancel'; });
            renderParsedInvoices();
        });
        $(document).on('click', '#btnCommitImportSales', function() {
            if (!parsedInvoices.length) return;
            const btn = $(this);
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Importing...');
            hideImportAlert();

            const payload = { invoices: parsedInvoices, sale_status: $('#importSaleStatus').val() || 'booked' };
            const branchSelect = document.getElementById('importSaleBranchId');
            if (branchSelect) payload.branch_id = branchSelect.value;

            $.ajax({
                url: "{{ route('sale.import.commit') }}",
                method: 'POST',
                data: JSON.stringify(payload),
                contentType: 'application/json',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}' },
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="fas fa-check-circle mr-1"></i> Confirm & Import Sales');
                    if (res.ok) {
                        showImportAlert('success', `<strong>${esc(res.message)}</strong> Reloading...`);
                        setTimeout(() => window.location.reload(), 1100);
                    } else {
                        showImportAlert('danger', esc(res.message || 'Import failed.'));
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fas fa-check-circle mr-1"></i> Confirm & Import Sales');
                    showImportAlert('danger', esc(xhr.responseJSON?.message || 'Error committing imported sales.'));
                }
            });
        });
    })();
</script>
@endcan
@endsection
