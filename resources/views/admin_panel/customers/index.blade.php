@extends('admin_panel.layout.app')

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    .cust-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 36px;
    }

    /* ── Compact ERP Header Bar ──────────────────────────────── */
    .cust-header {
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
    .cust-title-group {
        display: flex;
        align-items: center;
        gap: 11px;
    }
    .cust-title-icon {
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
    .cust-title {
        font-weight: 800;
        font-size: 1.1rem;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.015em;
        line-height: 1.2;
    }
    .cust-sub-inline {
        font-size: 0.77rem;
        color: #64748b;
        margin-top: 1px;
    }

    .cust-action-hub {
        display: flex;
        gap: 7px;
        flex-wrap: wrap;
        align-items: center;
    }
    .btn-cust-primary {
        background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%);
        color: #ffffff !important;
        border: none;
        height: 34px;
        padding: 0 14px;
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
    .btn-cust-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(79, 70, 229, 0.34);
    }
    .btn-cust-sub {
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
    .btn-cust-sub:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a !important;
        transform: translateY(-1px);
    }

    /* ── Compact KPI Stat Strip ──────────────────────────────── */
    .cust-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }
    .cust-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.02);
        display: flex;
        align-items: center;
        gap: 11px;
        position: relative;
        overflow: hidden;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    .cust-stat-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 2.5px;
    }
    .cust-stat-card.accent-primary::before { background: linear-gradient(90deg, #4f46e5, #818cf8); }
    .cust-stat-card.accent-success::before { background: linear-gradient(90deg, #059669, #34d399); }
    .cust-stat-card.accent-danger::before  { background: linear-gradient(90deg, #dc2626, #f87171); }
    .cust-stat-card.accent-warning::before { background: linear-gradient(90deg, #d97706, #fbbf24); }
    .cust-stat-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(15, 23, 42, 0.05);
    }
    .cust-stat-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .cust-stat-icon.primary { background: #eef2ff; color: #4f46e5; }
    .cust-stat-icon.success { background: #ecfdf5; color: #059669; }
    .cust-stat-icon.danger  { background: #fef2f2; color: #dc2626; }
    .cust-stat-icon.warning { background: #fef3c7; color: #d97706; }
    .cust-stat-val {
        font-weight: 800;
        font-size: 1.08rem;
        color: #0f172a;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .cust-stat-lbl {
        font-size: 0.72rem;
        color: #64748b;
        font-weight: 600;
    }

    /* ── Live AJAX Filter Bar ────────────────────────────────── */
    .cust-filter-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 14px;
        margin-bottom: 12px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.025);
    }
    .c-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .c-filter-search {
        flex: 1 1 230px;
        position: relative;
    }
    .c-filter-search .c-search-ico {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 12.5px;
        pointer-events: none;
    }
    .c-filter-search .c-search-spinner {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #4f46e5;
        font-size: 13px;
        display: none;
    }
    .c-filter-select {
        flex: 0 1 142px;
        min-width: 120px;
    }
    .c-ctrl {
        height: 35px !important;
        border-radius: 8px !important;
        border: 1px solid #cbd5e1 !important;
        font-size: 0.81rem !important;
        color: #1e293b !important;
        background-color: #ffffff !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .c-ctrl:focus {
        border-color: #4f46e5 !important;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12) !important;
        outline: none;
    }
    .c-icon-btn {
        height: 35px;
        width: 35px;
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
    .c-icon-btn:hover {
        background: #eef2ff;
        border-color: #a5b4fc;
        color: #4f46e5;
    }

    /* ── Unified ERP Table Card (Minimal Horizontal Scroll) ──── */
    .cust-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.035);
        overflow: hidden;
    }
    .cust-table-wrap {
        padding: 10px 14px 12px 14px;
        transition: opacity 0.15s ease;
    }
    .cust-table-wrap.is-loading {
        opacity: 0.55;
        pointer-events: none;
    }
    .c-table-scroll {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .c-dt-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 8px;
        padding-bottom: 8px;
        border-bottom: 1px solid #f1f5f9;
    }
    .cust-table-wrap .dataTables_wrapper .dataTables_length {
        margin: 0 !important;
    }
    .cust-table-wrap .dataTables_wrapper .dataTables_length label {
        margin: 0 !important;
        font-size: 0.81rem;
        color: #475569;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .cust-table-wrap .dataTables_wrapper .dataTables_length select {
        min-width: 72px !important;
        width: auto !important;
        height: 31px !important;
        line-height: 1.2 !important;
        padding: 3px 26px 3px 10px !important;
        border-radius: 7px !important;
        border: 1px solid #cbd5e1 !important;
        background-color: #f8fafc !important;
        color: #0f172a !important;
        font-weight: 600 !important;
        font-size: 0.81rem !important;
        margin: 0 !important;
        cursor: pointer;
    }
    .cust-count-pill {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        font-size: 0.77rem;
        font-weight: 600;
        padding: 4px 12px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .c-dt-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 8px;
    }
    .cust-table-wrap .dataTables_wrapper .dataTables_info {
        font-size: 0.79rem;
        color: #64748b;
        padding-top: 0 !important;
    }
    .cust-table-wrap .dataTables_wrapper .dataTables_paginate .pagination {
        margin: 0 !important;
    }
    .cust-table-wrap .page-item.active .page-link {
        background-color: #4f46e5;
        border-color: #4f46e5;
        color: #fff;
    }
    .cust-table-wrap .page-link {
        color: #334155;
        border-radius: 6px;
        margin: 0 2px;
        font-size: 0.79rem;
        padding: 4px 9px;
    }

    /* Crisp Compact Single-Line ERP Table */
    .cust-datanew {
        width: 100% !important;
        margin-bottom: 0 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }
    .cust-datanew thead th {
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
    .cust-datanew thead th:first-child { border-top-left-radius: 8px; }
    .cust-datanew thead th:last-child  { border-top-right-radius: 8px; }
    .cust-datanew tbody td {
        padding: 8px 10px !important;
        vertical-align: middle !important;
        font-size: 0.825rem;
        border-bottom: 1px solid #f1f5f9 !important;
        color: #1e293b;
        white-space: nowrap;
        transition: background-color 0.14s ease;
    }
    .cust-datanew tbody tr.cust-clickable-row {
        cursor: pointer;
    }
    .cust-datanew tbody tr:hover td {
        background-color: #f8fafc;
    }

    .c-code-pill {
        display: inline-block;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.75rem;
        font-weight: 700;
        color: #4338ca;
        background: #eef2ff;
        border: 1px solid #e0e7ff;
        padding: 2px 7px;
        border-radius: 5px;
    }
    .cust-identity-inline {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        max-width: 280px;
    }
    .cust-avatar-sm {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
        color: #4338ca;
        font-weight: 800;
        font-size: 0.74rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid #c7d2fe;
    }
    .cust-name-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 175px;
        font-size: 0.835rem;
    }
    .c-phone-inline {
        font-size: 0.81rem;
        color: #334155;
        font-weight: 500;
    }
    .c-loc-inline {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        max-width: 210px;
    }
    .c-city-text {
        font-size: 0.81rem;
        color: #334155;
        font-weight: 500;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 115px;
    }

    .c-pill {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 1.5px 6px;
        border-radius: 5px;
        font-size: 0.68rem;
        font-weight: 600;
        line-height: 1.35;
        white-space: nowrap;
    }
    .c-pill-both { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
    .c-pill-type { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
    .c-pill-prov { background: #f5f3ff; color: #5b21b6; border: 1px solid #ddd6fe; }

    .c-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .c-status-active   { background: #dcfce7; color: #166534; }
    .c-status-inactive { background: #f1f5f9; color: #64748b; }

    /* Compact Row Action Buttons */
    .cust-row-actions {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        justify-content: flex-end;
    }
    .cust-row-actions .btn-action {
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
    .cust-row-actions .btn-action:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }
    .cust-row-actions .btn-action.btn-view:hover   { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
    .cust-row-actions .btn-action.btn-pay:hover    { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
    .cust-row-actions .btn-action.btn-edit:hover   { background: #eef2ff; color: #4f46e5; border-color: #c7d2fe; }
    .cust-row-actions .btn-action.btn-delete:hover { background: #fef2f2; color: #dc2626; border-color: #fecaca; }

    /* Details Modal Cards */
    .detail-item {
        background: #f8fafc;
        border-radius: 8px;
        padding: 9px 12px;
        border: 1px solid #eef2f6;
        height: 100%;
    }
    .detail-label {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 2px;
    }
    .detail-val {
        font-size: 0.88rem;
        font-weight: 600;
        color: #1e293b;
        word-break: break-word;
    }

    /* Mobile Cards View (<= 768px) */
    .mobile-cust-cards {
        display: none;
        padding: 10px;
        flex-direction: column;
        gap: 10px;
    }
    .cust-mcard {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        padding: 13px;
        box-shadow: 0 1px 6px rgba(15, 23, 42, 0.03);
        cursor: pointer;
    }
    .cust-mcard-hdr {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 6px;
    }
    .cust-mcard-title {
        font-weight: 700;
        font-size: 0.92rem;
        color: #0f172a;
    }
    .cust-mcard-details {
        display: flex;
        flex-direction: column;
        gap: 3px;
        font-size: 0.81rem;
        color: #475569;
        padding: 4px 0;
    }
    .cust-mcard-actions {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 7px;
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px dashed #e2e8f0;
    }

    @media (max-width: 991px) {
        .cust-stats-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .c-filter-select {
            flex: 1 1 140px;
        }
    }
    @media (max-width: 768px) {
        .cust-table-wrap {
            display: none !important;
        }
        .mobile-cust-cards {
            display: flex;
        }
    }
</style>

<div class="cust-page container-fluid px-3 px-md-4 pt-3">

    {{-- Compact Header Bar --}}
    <div class="cust-header">
        <div class="cust-title-group">
            <span class="cust-title-icon"><i class="fas fa-users"></i></span>
            <div>
                <h4 class="cust-title">Customer Management</h4>
                <div class="cust-sub-inline">Customer profiles, balances, locations &amp; click any row for full details</div>
            </div>
        </div>

        <div class="cust-action-hub">
            @can('customers.create')
                <a href="{{ route('customers.create') }}" class="btn-cust-primary">
                    <i class="fas fa-user-plus"></i> Add Customer
                </a>
            @endcan

            @can('customers.view')
                <a href="{{ route('customers.ledger') }}" class="btn-cust-sub" title="Customer Ledgers">
                    <i class="fas fa-book text-primary"></i> Ledger
                </a>
                <a href="{{ route('customer.payments') }}" class="btn-cust-sub" title="Customer Payments">
                    <i class="fas fa-money-bill-wave text-success"></i> Payments
                </a>
            @endcan

            <a href="{{ route('customers.inactive') }}" class="btn-cust-sub" title="Inactive Customers">
                <i class="fas fa-user-slash text-danger"></i> Inactive
            </a>

            <div class="dropdown">
                <button class="btn-cust-sub dropdown-toggle" type="button" id="custToolsDropdown" data-toggle="dropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-ellipsis-v text-secondary"></i> Tools
                </button>
                <div class="dropdown-menu dropdown-menu-right shadow-sm border-0 p-1" aria-labelledby="custToolsDropdown" style="border-radius: 10px; min-width: 185px; z-index: 1060;">
                    <button type="button" class="dropdown-item rounded py-2" data-toggle="modal" data-target="#customerImportModal" id="openCustomerImportModalBtn">
                        <i class="fas fa-file-upload text-primary mr-2"></i> Import CSV
                    </button>
                    <a class="dropdown-item rounded py-2" href="{{ route('customers.export') }}">
                        <i class="fas fa-file-download text-success mr-2"></i> Export CSV
                    </a>
                    <a class="dropdown-item rounded py-2" href="{{ route('customers.template') }}">
                        <i class="fas fa-file-csv text-secondary mr-2"></i> Download Template
                    </a>
                    <div class="dropdown-divider my-1"></div>
                    <a class="dropdown-item rounded py-2" href="{{ route('dynamic_fields.index', ['module' => 'customers']) }}">
                        <i class="fas fa-sliders-h text-dark mr-2"></i> Field Config
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-2" role="alert" style="border-radius: 9px;">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="outline: none;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 mb-2" role="alert" style="border-radius: 9px;">
            <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="outline: none;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    {{-- Compact KPI Strip --}}
    <div class="cust-stats-grid">
        <div class="cust-stat-card accent-primary">
            <div class="cust-stat-icon primary"><i class="fas fa-users"></i></div>
            <div>
                <div class="cust-stat-val">{{ $stats['total_customers'] ?? $customers->count() }}</div>
                <div class="cust-stat-lbl">Total Customers</div>
            </div>
        </div>
        <div class="cust-stat-card accent-success">
            <div class="cust-stat-icon success"><i class="fas fa-user-check"></i></div>
            <div>
                <div class="cust-stat-val">{{ $stats['active_customers'] ?? 0 }}</div>
                <div class="cust-stat-lbl">Active Accounts</div>
            </div>
        </div>
        <div class="cust-stat-card accent-danger">
            <div class="cust-stat-icon danger"><i class="fas fa-wallet"></i></div>
            <div>
                <div class="cust-stat-val">Rs. {{ number_format($stats['total_balance'] ?? 0, 0) }}</div>
                <div class="cust-stat-lbl">Opening Balances</div>
            </div>
        </div>
        <div class="cust-stat-card accent-warning">
            <div class="cust-stat-icon warning"><i class="fas fa-map-marked-alt"></i></div>
            <div>
                <div class="cust-stat-val">{{ $stats['total_cities'] ?? 0 }}</div>
                <div class="cust-stat-lbl">Cities Covered</div>
            </div>
        </div>
    </div>

    {{-- Live AJAX Search & Filter Bar --}}
    <div class="cust-filter-bar">
        <form method="GET" action="{{ route('customers.index') }}" id="customerFilterForm" class="c-filter-form" onsubmit="return false;">
            <div class="c-filter-search">
                <i class="fas fa-search c-search-ico"></i>
                <input type="text" name="search" id="cust_search_input" class="form-control c-ctrl"
                    placeholder="Type to live search name, code, phone, city, NTN..."
                    value="{{ request('search') }}"
                    autocomplete="off"
                    style="padding-left: 33px !important; padding-right: 30px !important;">
                <i class="fas fa-spinner fa-spin c-search-spinner" id="custSearchSpinner"></i>
            </div>

            <div class="c-filter-select">
                <select name="province" id="cust_search_province" class="form-control c-ctrl">
                    <option value="">All Provinces</option>
                    @foreach(app(\App\Services\LocationService::class)->getProvinces() as $p)
                        <option value="{{ $p }}" {{ request('province') == $p ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>

            <div class="c-filter-select">
                <select name="city" id="cust_search_city" class="form-control c-ctrl">
                    <option value="">All Cities</option>
                    @foreach(app(\App\Services\LocationService::class)->getCities(request('province')) as $c)
                        <option value="{{ $c }}" {{ request('city') == $c ? 'selected' : '' }}>{{ $c }}</option>
                    @endforeach
                </select>
            </div>

            <div class="c-filter-select">
                <select name="area" id="cust_search_area" class="form-control c-ctrl">
                    <option value="">All Areas</option>
                    @foreach(app(\App\Services\LocationService::class)->getAreas(request('city')) as $a)
                        <option value="{{ $a }}" {{ request('area') == $a ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>

            <div class="c-filter-select" style="flex: 0 1 130px; min-width: 110px;">
                <select name="customer_type" id="cust_filter_type" class="form-control c-ctrl">
                    <option value="">All Types</option>
                    @if(isset($dropdownLookups['customer_types']))
                        @foreach($dropdownLookups['customer_types'] as $optVal => $optLabel)
                            <option value="{{ $optVal }}" {{ request('customer_type') == $optVal ? 'selected' : '' }}>
                                {{ $optLabel }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>

            <button type="button" class="c-icon-btn" data-toggle="collapse" data-bs-toggle="collapse" data-target="#moreCustomerFilters" data-bs-target="#moreCustomerFilters" title="More Filters">
                <i class="fas fa-sliders-h"></i>
            </button>

            <button type="button" id="btnResetCustomerFilters" class="c-icon-btn" title="Reset All Filters">
                <i class="fas fa-undo"></i>
            </button>

            {{-- Collapsible Extra Filters --}}
            <div class="collapse w-100 pt-2 mt-1 border-top {{ (request('party_type') || request('zone') || request('filer_type') || request('status')) ? 'show' : '' }}" id="moreCustomerFilters">
                <div class="row g-2 align-items-center">
                    <div class="col-md-3 col-6 mb-1">
                        <select name="party_type" id="cust_filter_party_type" class="form-control c-ctrl">
                            <option value="">All Party Roles</option>
                            <option value="customer" {{ request('party_type') == 'customer' ? 'selected' : '' }}>Customer Only</option>
                            <option value="both" {{ request('party_type') == 'both' ? 'selected' : '' }}>Both (Cust &amp; Vend)</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-6 mb-1">
                        <select name="zone" id="cust_filter_zone" class="form-control c-ctrl">
                            <option value="">All Zones</option>
                            @if(isset($dropdownLookups['zones']))
                                @foreach($dropdownLookups['zones'] as $optVal => $optLabel)
                                    <option value="{{ $optVal }}" {{ request('zone') == $optVal ? 'selected' : '' }}>
                                        {{ $optLabel }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-md-3 col-6 mb-1">
                        <select name="filer_type" id="cust_filter_filer" class="form-control c-ctrl">
                            <option value="">All Tax Status</option>
                            <option value="filer" {{ request('filer_type') == 'filer' ? 'selected' : '' }}>Filer</option>
                            <option value="non_filer" {{ request('filer_type') == 'non_filer' ? 'selected' : '' }}>Non-Filer</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-6 mb-1">
                        <select name="status" id="cust_filter_status" class="form-control c-ctrl">
                            <option value="">All Status</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- Unified ERP Table Card --}}
    <div class="cust-card">
        {{-- Desktop Compact Table View --}}
        <div class="cust-table-wrap" id="custTableWrap">
            <div class="d-flex align-items-center justify-content-end mb-2" id="custEmptyCountBar" style="{{ $customers->count() > 0 ? 'display:none !important;' : '' }}">
                <span class="cust-count-pill">Showing <strong id="custTotalCountFallback">{{ $customers->count() }}</strong> records</span>
            </div>

            <div class="c-table-scroll">
                <table class="table table-hover cust-datanew" id="customersTable">
                    <thead>
                        <tr>
                            <th style="width: 85px;">Code</th>
                            <th>Customer Name</th>
                            <th>Contact</th>
                            <th>Location</th>
                            <th class="text-right">Balance</th>
                            <th class="text-center" style="width: 85px;">Status</th>
                            <th class="text-right pr-3" style="width: 160px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="customersTableBody">
                        @include('admin_panel.customers.partials.table_rows', ['customers' => $customers])
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Mobile Cards View (<= 768px) --}}
        <div class="mobile-cust-cards" id="customersMobileCards">
            @include('admin_panel.customers.partials.mobile_cards', ['customers' => $customers])
        </div>
    </div>

</div>

{{-- Customer Details Modal (Click Any Row / Eye Icon) --}}
<div class="modal fade" id="customerDetailsModal" tabindex="-1" role="dialog" aria-labelledby="customerDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:14px; overflow:hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg,#0f172a,#1e293b); color:#fff; border-bottom: none;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="customerDetailsModalLabel">
                        <i class="fas fa-user-circle mr-2 text-primary"></i> <span id="modalCustomerName">Customer Details</span>
                    </h5>
                    <small style="color: rgba(255,255,255,0.72);" id="modalCustomerCode">Loading...</small>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="opacity:.8; text-shadow:none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body p-3 p-md-4" style="background:#ffffff; max-height: calc(82vh - 110px); overflow-y: auto;">
                <div id="modalLoading" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="text-muted mt-2 mb-0">Loading customer information...</p>
                </div>

                <div id="modalDetailsContent" style="display: none;">
                    <div class="row g-2 mb-3">
                        <div class="col-sm-4 mb-2">
                            <div class="detail-item">
                                <div class="detail-label">Status</div>
                                <div class="mt-1" id="modalCustomerStatus">-</div>
                            </div>
                        </div>
                        <div class="col-sm-4 mb-2">
                            <div class="detail-item">
                                <div class="detail-label">Current Balance</div>
                                <div class="detail-val text-danger mt-1" id="modalCustomerBalance">-</div>
                            </div>
                        </div>
                        <div class="col-sm-4 mb-2">
                            <div class="detail-item d-flex align-items-center justify-content-end">
                                <a href="#" id="modalEditLink" class="btn btn-sm btn-primary font-weight-bold px-3">
                                    <i class="fas fa-edit mr-1"></i> Edit Customer
                                </a>
                            </div>
                        </div>
                    </div>

                    <div id="modalDynamicSections"></div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2">
                <button type="button" class="btn btn-secondary btn-sm px-3" data-dismiss="modal" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Customer CSV Import Modal --}}
<div class="modal fade" id="customerImportModal" tabindex="-1" role="dialog" aria-labelledby="customerImportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:14px; overflow:hidden;">
            <div class="modal-header" style="background: linear-gradient(135deg,#4f46e5,#7c3aed); color:#fff; border-bottom: none;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="customerImportModalLabel">
                        <i class="fas fa-file-upload mr-2"></i> Import Customers from CSV
                    </h5>
                    <small style="color: rgba(255,255,255,0.88);">
                        Create new customers or update existing records directly from spreadsheet.
                    </small>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="opacity:.85; text-shadow:none;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body p-4" style="background:#ffffff;">
                <form action="{{ route('customers.import.validate') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="alert alert-light border mb-3" style="border-radius: 10px;">
                        <div class="fw-bold text-dark mb-1" style="font-size: 0.9rem;">
                            <i class="fas fa-info-circle text-primary mr-1"></i> Import Tips
                        </div>
                        <ul class="mb-0 text-muted small pl-3">
                            <li>Include at least a <code>Customer Name</code> column. Match keys can be <code>Customer ID</code>, <code>Mobile</code>, or <code>Customer Name</code>.</li>
                            <li>Columns are automatically mapped to your configured system and dynamic fields.</li>
                            <li>Use <strong>Validate &amp; Preview</strong> to inspect changes before saving.</li>
                        </ul>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="fw-bold text-dark small">Import Mode</label>
                            <select name="import_mode" class="form-control c-ctrl" required>
                                <option value="upsert" selected>Create &amp; Update (Recommended)</option>
                                <option value="create_only">Create Only (Skip existing)</option>
                                <option value="update_only">Update Only (Ignore new)</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="fw-bold text-dark small">Auto-create Missing Data</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="autoCreateCustCheck" name="auto_create" value="1" checked>
                                <label class="form-check-label fw-bold ml-1" for="autoCreateCustCheck">
                                    Auto-create missing Types &amp; Zones
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="fw-bold text-dark small">Upload CSV File <span class="text-danger">*</span></label>
                        <input type="file" name="csv_file" class="form-control p-1" accept=".csv,.txt" required style="border-radius: 8px;">
                        <small class="text-muted">Supported formats: .csv, .txt (UTF-8 encoded). Max size: 10 MB.</small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top flex-wrap" style="gap: 10px;">
                        <a href="{{ route('customers.template') }}" class="btn btn-outline-primary btn-sm" style="border-radius: 8px;">
                            <i class="fas fa-download mr-1"></i> Download Template
                        </a>

                        <div class="d-flex flex-wrap" style="gap: 8px;">
                            <button type="button" class="btn btn-light btn-sm" data-dismiss="modal" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                            <button type="submit" name="action_type" value="preview" class="btn btn-primary btn-sm px-3 fw-bold" style="border-radius: 8px;">
                                <i class="fas fa-eye mr-1"></i> Validate &amp; Preview
                            </button>
                            <button type="submit" name="action_type" value="direct" class="btn btn-success btn-sm px-3 fw-bold" style="border-radius: 8px;">
                                <i class="fas fa-bolt mr-1"></i> Direct Import
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@include('admin_panel.partials.location_selector_script')
<script>
    $(document).ready(function() {
        setupLocationCascade({
            province: '#cust_search_province',
            city: '#cust_search_city',
            area: '#cust_search_area'
        });

        let custDataTable = null;
        let currentPageLength = 15;
        let currentRecordCount = {{ $customers->count() }};

        function initCustomerDataTable(recordCount) {
            currentRecordCount = typeof recordCount === 'number' ? recordCount : currentRecordCount;
            const $table = $('#customersTable');
            const $emptyBar = $('#custEmptyCountBar');

            try {
                if ($.fn.DataTable && $.fn.DataTable.isDataTable($table)) {
                    $table.DataTable().destroy();
                    custDataTable = null;
                }

                const hasDataRows = $table.find('tbody tr:not(.empty-row)').length > 0;
                if ($.fn.DataTable && hasDataRows) {
                    $emptyBar.attr('style', 'display:none !important;');
                    custDataTable = $table.DataTable({
                        "searching": false,
                        "pageLength": currentPageLength,
                        "lengthMenu": [[10, 15, 25, 50, 100], [10, 15, 25, 50, 100]],
                        "order": [],
                        "dom": "<'c-dt-top'l<'c-dt-count'>><'c-table-scroll'tr><'c-dt-bottom'ip>",
                        "drawCallback": function() {
                            $('.c-dt-count').html(
                                '<span class="cust-count-pill">Showing <strong>' +
                                currentRecordCount +
                                '</strong> records</span>'
                            );
                        }
                    });

                    $table.off('length.dt.custLen').on('length.dt.custLen', function(e, settings, len) {
                        currentPageLength = len;
                    });
                } else {
                    $emptyBar.attr('style', 'display:flex !important;');
                    $('#custTotalCountFallback').text(currentRecordCount);
                }
            } catch (err) {
                console.error('Customer DataTable error:', err);
            }
        }

        initCustomerDataTable({{ $customers->count() }});

        // ── Live AJAX Filtering ───────────────────────────────────────
        let filterTimer = null;
        let filterXhr = null;
        let suppressFilterFetch = false;

        function fetchCustomersAjax() {
            if (suppressFilterFetch) return;

            const params = {
                search: ($('#cust_search_input').val() || '').trim(),
                province: $('#cust_search_province').val() || '',
                city: $('#cust_search_city').val() || '',
                area: $('#cust_search_area').val() || '',
                customer_type: $('#cust_filter_type').val() || '',
                party_type: $('#cust_filter_party_type').val() || '',
                zone: $('#cust_filter_zone').val() || '',
                filer_type: $('#cust_filter_filer').val() || '',
                status: $('#cust_filter_status').val() || ''
            };

            if (filterXhr && filterXhr.readyState !== 4) {
                filterXhr.abort();
            }

            $('#custSearchSpinner').show();
            $('#custTableWrap').addClass('is-loading');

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
                url: "{{ route('customers.index', [], false) }}",
                type: 'GET',
                data: params,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(res) {
                    $('#custSearchSpinner').hide();
                    $('#custTableWrap').removeClass('is-loading');
                    if (res && res.success) {
                        const $table = $('#customersTable');
                        if ($.fn.DataTable && $.fn.DataTable.isDataTable($table)) {
                            $table.DataTable().destroy();
                        }
                        $('#customersTableBody').html(res.rows_html || '');
                        $('#customersMobileCards').html(res.mobile_html || '');
                        initCustomerDataTable(parseInt(res.count || 0, 10));
                    }
                },
                error: function(xhr, status) {
                    if (status === 'abort') return;
                    $('#custSearchSpinner').hide();
                    $('#custTableWrap').removeClass('is-loading');
                }
            });
        }

        $('#cust_search_input').on('input', function() {
            clearTimeout(filterTimer);
            filterTimer = setTimeout(fetchCustomersAjax, 220);
        });

        $('#cust_search_province, #cust_search_city, #cust_search_area, #cust_filter_type, #cust_filter_party_type, #cust_filter_zone, #cust_filter_filer, #cust_filter_status').on('change', function() {
            clearTimeout(filterTimer);
            filterTimer = setTimeout(fetchCustomersAjax, 80);
        });

        $('#btnResetCustomerFilters').on('click', function() {
            suppressFilterFetch = true;
            $('#cust_search_input').val('');
            $('#cust_search_province').val('').trigger('change');
            $('#cust_search_city').val('').trigger('change');
            $('#cust_search_area').val('');
            $('#cust_filter_type').val('');
            $('#cust_filter_party_type').val('');
            $('#cust_filter_zone').val('');
            $('#cust_filter_filer').val('');
            $('#cust_filter_status').val('');
            suppressFilterFetch = false;
            fetchCustomersAjax();
        });

        // ── Customer Details Modal (Click Any Row or View Button) ─────
        function openCustomerDetailsModal(customerId) {
            if (!customerId) return;

            $('#modalCustomerName').text('Customer Details');
            $('#modalCustomerCode').text('Loading...');
            $('#modalLoading').show();
            $('#modalDetailsContent').hide();
            $('#modalDynamicSections').empty();

            const editUrl = "{{ route('customers.edit', '__ID__') }}".replace('__ID__', customerId);
            $('#modalEditLink').attr('href', editUrl);

            $('#customerDetailsModal').modal('show');

            $.ajax({
                url: "{{ url('customers') }}/" + customerId + "/details",
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        $('#modalCustomerName').text(res.customer.customer_name);
                        $('#modalCustomerCode').text('Customer Code: ' + (res.customer.customer_id || 'N/A'));

                        const statusBadge = res.customer.status === 'active'
                            ? '<span class="c-status-pill c-status-active">Active</span>'
                            : '<span class="c-status-pill c-status-inactive">Inactive</span>';
                        $('#modalCustomerStatus').html(statusBadge);

                        const balance = parseFloat(res.customer.balance) || 0;
                        $('#modalCustomerBalance').text('Rs. ' + balance.toLocaleString('en-US', { minimumFractionDigits: 2 }));

                        const sections = {};
                        (res.fields || []).forEach(function(f) {
                            const sec = f.section || 'General Information';
                            if (!sections[sec]) sections[sec] = [];
                            sections[sec].push(f);
                        });

                        let html = '';
                        for (const secName in sections) {
                            html += '<div class="mb-3">';
                            html += '<h6 class="fw-bold text-primary border-bottom pb-1 mb-2" style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.04em;">';
                            html += '<i class="fas fa-folder-open mr-2"></i>' + secName;
                            html += '</h6>';
                            html += '<div class="row g-2">';

                            sections[secName].forEach(function(item) {
                                html += '<div class="col-sm-6 col-md-4 mb-2">';
                                html += '<div class="detail-item">';
                                html += '<div class="detail-label">' + item.label + '</div>';

                                let displayVal = item.formatted;
                                if (!displayVal || displayVal === '-') {
                                    displayVal = '<span class="text-muted font-italic">Not specified</span>';
                                } else if (item.type === 'url' && item.value) {
                                    displayVal = '<a href="' + item.value + '" target="_blank" class="text-primary"><i class="fas fa-external-link-alt mr-1"></i>' + item.value + '</a>';
                                }

                                html += '<div class="detail-val">' + displayVal + '</div>';
                                html += '</div></div>';
                            });

                            html += '</div></div>';
                        }

                        $('#modalDynamicSections').html(html);
                        $('#modalLoading').hide();
                        $('#modalDetailsContent').fadeIn(160);
                    } else {
                        $('#modalLoading').html('<div class="alert alert-danger">Failed to load customer details.</div>');
                    }
                },
                error: function() {
                    $('#modalLoading').html('<div class="alert alert-danger">An error occurred while fetching customer details.</div>');
                }
            });
        }

        $(document).on('click', '.btn-view-customer', function(e) {
            e.preventDefault();
            e.stopPropagation();
            openCustomerDetailsModal($(this).data('id'));
        });

        $(document).on('click', '.cust-clickable-row', function(e) {
            if ($(e.target).closest('a, button, .cust-row-actions, .cust-mcard-actions').length) {
                return;
            }
            openCustomerDetailsModal($(this).data('id'));
        });

        // ── Delete Confirmation ───────────────────────────────────────
        $(document).on('click', '.btn-delete-customer', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const url = $(this).data('url');
            const name = $(this).data('name') || 'this customer';
            if (!url) return;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Delete Customer?',
                    text: 'Are you sure you want to delete ' + name + '?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, Delete'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        window.location.href = url;
                    }
                });
            } else if (confirm('Are you sure you want to delete ' + name + '?')) {
                window.location.href = url;
            }
        });
    });
</script>
@endsection
