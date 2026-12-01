@extends('admin_panel.layout.app')

@section('content')
<style>
    /* Standardized Sale Report Pattern Styling */
    .sale-report-container {
        padding: 10px 14px;
        background: #f1f5f9;
        min-height: calc(100vh - 75px);
    }
    .sale-filter-label {
        margin-right: 4px !important;
        margin-bottom: 0 !important;
        white-space: nowrap;
        font-weight: 700;
        font-size: .78rem;
        color: #475569;
    }
    .summary-pill-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        overflow-x: auto;
        white-space: nowrap;
    }
    .stat-pill {
        flex: 1 1 0px;
        padding: 8px 12px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        text-align: center;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .stat-pill .stat-label {
        font-size: .62rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }
    .stat-pill .stat-val {
        font-size: .95rem;
        font-weight: 800;
        line-height: 1.2;
    }

    /* Statement Card Styling */
    .statement-card {
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.04), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .statement-header {
        padding: 12px 16px;
        background: #1e293b;
        color: #ffffff !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .statement-header h6 {
        margin: 0;
        font-weight: 700;
        font-size: .92rem;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        color: #ffffff !important;
    }
    .statement-header .badge {
        font-size: 10px;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 4px;
    }
    .header-badge-assets {
        background: rgba(56, 189, 248, 0.18) !important;
        color: #38bdf8 !important;
        border: 1px solid rgba(56, 189, 248, 0.4) !important;
    }
    .header-badge-liab {
        background: rgba(251, 113, 133, 0.18) !important;
        color: #fb7185 !important;
        border: 1px solid rgba(251, 113, 133, 0.4) !important;
    }

    .statement-body {
        padding: 14px;
        flex-grow: 1;
    }

    /* Table inside Balance Sheet */
    .bs-table {
        width: 100%;
        margin-bottom: 0;
        font-size: 0.82rem;
        border-collapse: separate;
        border-spacing: 0;
    }
    .bs-table td {
        padding: 8px 10px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .bs-section-title {
        font-weight: 800;
        font-size: 0.78rem;
        text-transform: uppercase;
        color: #334155;
        background: #f8fafc;
        padding: 6px 10px !important;
        border-radius: 6px;
        margin-top: 10px;
        margin-bottom: 4px;
    }
    .bs-sub-row {
        padding-left: 20px !important;
        color: #475569;
    }
    .bs-amount {
        text-align: right;
        font-weight: 700;
        font-family: 'Courier New', Courier, monospace;
        font-size: 0.86rem;
    }
    .bs-subtotal-row {
        font-weight: 700;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0 !important;
        border-bottom: 1px dashed #cbd5e1 !important;
    }
    .bs-subtotal-row td {
        padding: 8px 10px !important;
    }

    /* Clickable Interactive Balance Sheet Rows */
    .bs-clickable-row {
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.1s ease;
    }
    .bs-clickable-row:hover {
        background-color: #f1f5f9 !important;
    }
    .bs-clickable-row:hover .bs-sub-row {
        color: #0284c7 !important;
        font-weight: 600;
    }
    .bs-link-icon {
        opacity: 0;
        font-size: 9px;
        margin-left: 6px;
        color: #94a3b8;
        transition: opacity 0.15s ease, color 0.15s ease;
    }
    .bs-clickable-row:hover .bs-link-icon {
        opacity: 1;
        color: #0284c7;
    }
    .bs-clickable-pill {
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .bs-clickable-pill:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08);
    }

    .statement-footer-banner {
        padding: 12px 16px;
        background: #1e293b;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-weight: 800;
        font-size: 0.95rem;
    }

    /* Mobile Responsive Card Layout */
    .mob-metric-card {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 8px 6px;
        text-align: center;
        height: 100%;
    }
    .mob-metric-label {
        font-size: 10px;
        color: #64748b;
        font-weight: 600;
    }
    .mob-metric-val {
        font-size: 12.5px;
        font-weight: 800;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    @media print {
        body { background: #ffffff !important; font-size: 11px; }
        .no-print, header, .sidebar, .navbar, footer { display: none !important; }
        .sale-report-container { padding: 0 !important; background: #fff !important; }
        .statement-card { border: 1px solid #cbd5e1 !important; box-shadow: none !important; margin-bottom: 15px !important; }
        .statement-header, .statement-footer-banner { background: #0f172a !important; color: #fff !important; -webkit-print-color-adjust: exact; }
    }
</style>

<div class="sale-report-container">

    {{-- DESKTOP FILTER HEADER CARD (d-none d-md-block Standard Pattern) --}}
    <div class="card border-0 shadow-sm mb-2 no-print d-none d-md-block" style="border-radius: 10px;">
        <div class="card-body py-2 px-3">
            <form id="bsFormDesk">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    
                    {{-- Left Title --}}
                    <div class="d-flex align-items-center me-3">
                        <span class="fw-bold text-dark fs-6 text-nowrap" style="letter-spacing: -0.2px;">
                            <i class="fa-solid fa-scale-balanced text-primary me-2"></i>Balance Sheet Statement
                        </span>
                    </div>

                    {{-- Mid Date Input & Presets --}}
                    <div class="d-flex align-items-center me-auto flex-wrap" style="gap: 12px !important;">
                        <div class="d-flex align-items-center gap-1">
                            <label for="bs_date_desk" class="sale-filter-label mb-0 ms-1 me-1">As-of Date:</label>
                            <input type="date" id="bs_date_desk" class="form-control form-control-sm fw-bold bsDateInput" value="{{ date('Y-m-d') }}" style="height: 32px; width: 145px; font-size: .78rem; border-radius: 6px;">
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 btn-bs-preset" data-preset="today" style="font-size: 11px; height: 28px;">Today</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 btn-bs-preset" data-preset="this_month" style="font-size: 11px; height: 28px;">This Month End</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 btn-bs-preset" data-preset="last_month" style="font-size: 11px; height: 28px;">Last Month End</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 btn-bs-preset" data-preset="year_end" style="font-size: 11px; height: 28px;">Year End</button>
                        </div>
                    </div>

                    {{-- Right Action Buttons --}}
                    <div class="d-flex align-items-center ms-auto" style="gap: 10px !important;">
                        <button type="button" class="btn btn-primary btn-sm px-3 fw-bold d-inline-flex align-items-center btnGenerateTrigger" style="height: 32px; border-radius: 6px; font-size: .78rem; margin-right: 8px !important;">
                            <i class="fas fa-arrows-rotate me-1"></i> Generate
                        </button>
                        <button type="button" class="btn btn-light border btn-sm px-3 fw-bold text-secondary d-inline-flex align-items-center btnResetTrigger" style="height: 32px; border-radius: 6px; font-size: .78rem; margin-right: 8px !important;">
                            <i class="fas fa-undo me-1"></i> Today
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-bold d-inline-flex align-items-center btnPrintReport" style="height: 32px; border-radius: 6px; font-size: .78rem;">
                            <i class="fas fa-print me-1"></i> Print
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- MOBILE FILTER HEADER CARD (d-md-none With Top Margin) --}}
    <div class="card border-0 shadow-sm mb-3 no-print d-md-none mt-2" style="border-radius: 12px;">
        <div class="card-body p-3">
            <form id="bsFormMob">
                <div class="row g-2">
                    <div class="col-12 mb-1">
                        <span class="fw-bold text-dark fs-6">
                            <i class="fa-solid fa-scale-balanced text-primary me-2"></i>Balance Sheet Statement
                        </span>
                    </div>

                    {{-- As-of Date --}}
                    <div class="col-12 mb-1">
                        <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 11px;">As-of Date</label>
                        <input type="date" id="bs_date_mob" class="form-control form-control-sm bsDateInput" value="{{ date('Y-m-d') }}" style="font-size: 11px;">
                    </div>

                    {{-- Full Width Generate Button --}}
                    <div class="col-12 my-2">
                        <button type="button" class="btn btn-primary w-100 py-2 fw-bold rounded-3 shadow-sm btnGenerateTrigger" style="background-color: #3b82f6; border-color: #3b82f6; font-size: 13px;">
                            <i class="fas fa-arrows-rotate me-1"></i> Generate Statement
                        </button>
                    </div>

                    {{-- Reset & Print Actions --}}
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-center gap-2 pt-1" style="gap: 10px !important;">
                            <button type="button" class="btn btn-light border btn-sm flex-fill fw-bold text-secondary btnResetTrigger" style="font-size: 11px; margin-right: 8px !important;">
                                <i class="fas fa-undo me-1"></i> Reset Today
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm flex-fill fw-bold btnPrintReport" style="font-size: 11px;">
                                <i class="fas fa-print me-1"></i> Print
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- DESKTOP EXECUTIVE SUMMARY PILLS BAR (Responsive 6-col Grid, No Horizontal Scroll) --}}
    <div class="row g-2 mb-3 d-none d-md-flex">
        <div class="col-md-4 col-xl-2">
            <div class="stat-pill h-100 bs-clickable-pill" onclick="$('html, body').animate({scrollTop: $('#lblAssetsGrandTotal').offset().top - 200}, 300)" title="Scroll to Assets" style="background: #f0f9ff; border-color: #bae6fd;">
                <div class="stat-label text-info"><i class="fa-solid fa-building-columns me-1"></i>Total Assets</div>
                <div class="stat-val text-primary" id="pillAssets">Rs 0.00</div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="stat-pill h-100 bs-clickable-pill" onclick="$('html, body').animate({scrollTop: $('#lblLiabTotal').offset().top - 200}, 300)" title="Scroll to Liabilities" style="background: #fef2f2; border-color: #fca5a5;">
                <div class="stat-label text-danger"><i class="fa-solid fa-hand-holding-dollar me-1"></i>Total Liabilities</div>
                <div class="stat-val text-danger" id="pillLiabilities">Rs 0.00</div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="stat-pill h-100 bs-clickable-pill" onclick="window.open('{{ route('report.profit_loss') }}', '_blank')" title="Click to view Profit & Loss Report" style="background: #f0fdf4; border-color: #86efac;">
                <div class="stat-label text-success"><i class="fa-solid fa-chart-pie me-1"></i>Owner's Equity <i class="fas fa-arrow-up-right-from-square" style="font-size: 8px;"></i></div>
                <div class="stat-val text-success" id="pillEquity">Rs 0.00</div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="stat-pill h-100 bs-clickable-pill" onclick="$('html, body').animate({scrollTop: $('#secDiscountsAnalysis').offset().top - 100}, 300)" title="Click to view Discounts Analysis" style="background: #faf5ff; border-color: #e9d5ff;">
                <div class="stat-label" style="color: #7e22ce;"><i class="fa-solid fa-tags me-1"></i>Our Margin</div>
                <div class="stat-val" style="color: #6b21a8;" id="pillOurDiscount">Rs 0.00</div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="stat-pill h-100 bs-clickable-pill" onclick="openCompDiscLedger()" title="Click to view Company Discount Ledger" style="background: #fffbeb; border-color: #fde68a;">
                <div class="stat-label" style="color: #b45309;"><i class="fa-solid fa-handshake-angle me-1"></i>Cust. Disc Pool <i class="fas fa-arrow-up-right-from-square" style="font-size: 8px;"></i></div>
                <div class="stat-val" style="color: #b45309;" id="pillCompanyDiscount">Rs 0.00</div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="stat-pill h-100" style="background: #f8fafc; border-color: #cbd5e1;">
                <div class="stat-label text-secondary"><i class="fa-solid fa-check-double me-1"></i>Equation Status</div>
                <div class="stat-val text-dark" id="pillStatus" style="font-size: .80rem;"><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-check-circle me-1"></i>Balanced</span></div>
            </div>
        </div>
    </div>

    {{-- MOBILE SUMMARY METRIC GRID (2 Columns col-6 d-md-none) --}}
    <div class="row g-2 mb-3 d-md-none no-print px-1">
        <div class="col-6 mb-1">
            <div class="mob-metric-card" style="background: #f0f9ff; border-color: #bae6fd;">
                <span class="mob-metric-label text-info"><i class="fas fa-building-columns text-primary me-1"></i>Total Assets</span>
                <div class="mob-metric-val text-primary mt-1" id="mobPillAssets">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card" style="background: #fef2f2; border-color: #fca5a5;">
                <span class="mob-metric-label text-danger"><i class="fas fa-hand-holding-dollar text-danger me-1"></i>Total Liabilities</span>
                <div class="mob-metric-val text-danger mt-1" id="mobPillLiabilities">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card" style="background: #f0fdf4; border-color: #86efac;">
                <span class="mob-metric-label text-success"><i class="fas fa-chart-pie text-success me-1"></i>Owner's Equity</span>
                <div class="mob-metric-val text-success mt-1" id="mobPillEquity">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card" style="background: #faf5ff; border-color: #e9d5ff;">
                <span class="mob-metric-label" style="color: #7e22ce;"><i class="fas fa-tags me-1"></i>ہمارا ڈسکاؤنٹ</span>
                <div class="mob-metric-val mt-1" style="color: #6b21a8;" id="mobPillOurDiscount">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card" onclick="openCompDiscLedger()" style="background: #fffbeb; border-color: #fde68a;">
                <span class="mob-metric-label" style="color: #b45309;"><i class="fas fa-handshake-angle me-1"></i>کمپنی ڈسکاؤنٹ</span>
                <div class="mob-metric-val mt-1" style="color: #b45309;" id="mobPillCompanyDiscount">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card" style="background: #f8fafc; border-color: #cbd5e1;">
                <span class="mob-metric-label text-secondary"><i class="fas fa-check-double text-secondary me-1"></i>Balance Status</span>
                <div class="mob-metric-val text-dark mt-1" id="mobPillStatus"><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5" style="font-size:10px;"><i class="fas fa-check-circle me-1"></i>Balanced</span></div>
            </div>
        </div>
    </div>

    {{-- Loader --}}
    <div id="loader" style="display:none; text-align:center; padding: 30px;">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="small text-muted mt-2">Computing Financial Balance Sheet…</div>
    </div>

    {{-- MAIN STATEMENT CONTAINER --}}
    <div id="bsContent">
        
        {{-- Statement Date Subheader --}}
        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
            <span class="fw-bold text-secondary small">
                <i class="far fa-calendar-alt text-primary me-1"></i><span id="reportDateBadge">As of {{ date('d M, Y') }}</span>
            </span>
            <span class="badge bg-white text-dark border px-2 py-1 fw-semibold small shadow-sm">
                Currency: PKR (Rs)
            </span>
        </div>

        {{-- 2-COLUMN DUAL FINANCIAL STATEMENT (Side-by-Side on Desktop, Stacked on Mobile) --}}
        <div class="row g-3">
            
            {{-- LEFT COLUMN: ASSETS --}}
            <div class="col-12 col-md-6">
                <div class="statement-card">
                    <div class="statement-header" style="border-bottom: 3px solid #0284c7;">
                        <div class="d-flex align-items-center">
                            <i class="fa-solid fa-coins fs-5 me-2" style="color: #38bdf8;"></i>
                            <h6 class="text-white mb-0 fw-bold">1. ASSETS</h6>
                        </div>
                        <span class="badge header-badge-assets">Resource Holdings</span>
                    </div>

                    <div class="statement-body">
                        
                        {{-- CURRENT ASSETS SECTION --}}
                        <div class="bs-section-title d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-wallet text-primary me-1"></i>Current Assets</span>
                            <span class="text-muted" style="font-size: 10px;">Liquid & Inventories</span>
                        </div>

                        <table class="bs-table">
                            <tbody id="cashBankRows">
                                {{-- Dynamically Loaded Cash & Bank Accounts --}}
                            </tbody>
                            <tbody>
                                <tr class="bs-clickable-row" onclick="window.open('{{ route('report.parties_balance') }}?report_type=RECEIVABLE', '_blank')" title="Click to view Customer Receivables Report">
                                    <td class="bs-sub-row"><i class="fas fa-users-line text-info me-2"></i>Accounts Receivable <i class="fas fa-arrow-up-right-from-square bs-link-icon"></i></td>
                                    <td class="bs-amount text-primary" id="lblReceivables">Rs 0.00</td>
                                </tr>
                                <tr class="bs-clickable-row" onclick="window.open('{{ route('report.item_stock') }}', '_blank')" title="Stock = Gross TP - Own Margin + Purchase Tax + Adv Tax (0.1%)">
                                    <td class="bs-sub-row">
                                        <i class="fas fa-boxes-stacked text-warning me-2"></i>Inventory on Hand (Stock Report) <i class="fas fa-arrow-up-right-from-square bs-link-icon"></i>
                                        <div class="text-muted" style="font-size: 9.5px; padding-left: 22px;">Gross TP &minus; Own Margin + Purchase Tax + Adv Tax (0.1%)</div>
                                    </td>
                                    <td class="bs-amount text-dark fw-bold" id="lblInventory">Rs 0.00</td>
                                </tr>
                                <tr class="bs-subtotal-row">
                                    <td class="fw-bold text-dark">Total Current Assets</td>
                                    <td class="bs-amount text-primary fs-6" id="lblCurrentAssetsTotal">Rs 0.00</td>
                                </tr>
                            </tbody>
                        </table>

                        {{-- FIXED ASSETS SECTION --}}
                        <div class="bs-section-title d-flex justify-content-between align-items-center mt-3">
                            <span><i class="fas fa-building text-secondary me-1"></i>Fixed Assets</span>
                            <span class="text-muted" style="font-size: 10px;">Property & Equipment</span>
                        </div>

                        <table class="bs-table">
                            <tbody>
                                <tr>
                                    <td class="bs-sub-row text-muted italic" style="font-size: 11px;">Property, Plant & Equipment</td>
                                    <td class="bs-amount text-muted">Rs 0.00</td>
                                </tr>
                                <tr class="bs-subtotal-row">
                                    <td class="fw-bold text-dark">Total Fixed Assets</td>
                                    <td class="bs-amount text-secondary" id="lblFixedAssetsTotal">Rs 0.00</td>
                                </tr>
                            </tbody>
                        </table>

                    </div>

                    {{-- ASSETS GRAND TOTAL BANNER --}}
                    <div class="statement-footer-banner">
                        <span>TOTAL ASSETS</span>
                        <span class="text-info fs-5" id="lblAssetsGrandTotal">Rs 0.00</span>
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN: LIABILITIES & EQUITY --}}
            <div class="col-12 col-md-6">
                <div class="statement-card">
                    <div class="statement-header" style="border-bottom: 3px solid #e11d48;">
                        <div class="d-flex align-items-center">
                            <i class="fa-solid fa-scale-balanced fs-5 me-2" style="color: #fb7185;"></i>
                            <h6 class="text-white mb-0 fw-bold">2. LIABILITIES & EQUITY</h6>
                        </div>
                        <span class="badge header-badge-liab">Claims & Ownership</span>
                    </div>

                    <div class="statement-body">
                        
                        {{-- CURRENT LIABILITIES SECTION --}}
                        <div class="bs-section-title d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-file-invoice-dollar text-danger me-1"></i>Current Liabilities</span>
                            <span class="text-muted" style="font-size: 10px;">Short-Term Payables</span>
                        </div>

                        <table class="bs-table">
                            <tbody>
                                <tr class="bs-clickable-row" onclick="window.open('{{ route('report.payable') }}', '_blank')" title="Click to view Vendor Payables Report">
                                    <td class="bs-sub-row"><i class="fas fa-truck-field text-danger me-2"></i>Accounts Payable (Vendors) <i class="fas fa-arrow-up-right-from-square bs-link-icon"></i></td>
                                    <td class="bs-amount text-danger" id="lblPayables">Rs 0.00</td>
                                </tr>
                                <tr class="bs-clickable-row" id="rowCustomerDiscLiability" onclick="openCompDiscLedger()" title="Click to view Company Discount & Claims Ledger">
                                    <td class="bs-sub-row">
                                        <i class="fas fa-users text-warning me-2"></i>Customer Discount Liability
                                        <i class="fas fa-arrow-up-right-from-square bs-link-icon"></i>
                                    </td>
                                    <td class="bs-amount text-warning fw-bold" id="lblCustomerDiscLiability">Rs 0.00</td>
                                </tr>
                                <tr class="bs-clickable-row" id="rowReturnClaimsLiability" onclick="window.open('{{ route('report.discount_reconciliation') }}', '_blank')" title="Click to view Return / Expiry / Custom Claims Breakdown">
                                    <td class="bs-sub-row">
                                        <i class="fas fa-rotate-left text-danger me-2"></i>Return / Expiry &amp; Claims Liability
                                        <div id="customHeadsBadges" class="mt-1 d-flex flex-wrap gap-1" style="padding-left: 22px;"></div>
                                    </td>
                                    <td class="bs-amount text-danger fw-bold" id="lblReturnClaimsLiability">Rs 0.00</td>
                                </tr>
                                <tr class="bs-subtotal-row">
                                    <td class="fw-bold text-dark">Total Current Liabilities & Claims</td>
                                    <td class="bs-amount text-danger fs-6" id="lblLiabTotal">Rs 0.00</td>
                                </tr>
                            </tbody>
                        </table>

                        {{-- OWNER'S EQUITY SECTION --}}
                        <div class="bs-section-title d-flex justify-content-between align-items-center mt-3">
                            <span><i class="fas fa-chart-pie text-success me-1"></i>Owner's Equity</span>
                            <span class="text-muted" style="font-size: 10px;">Assets &minus; Liabilities</span>
                        </div>

                        <table class="bs-table">
                            <tbody>
                                <tr class="bs-clickable-row" onclick="window.open('{{ route('report.profit_loss') }}', '_blank')" title="Click to view Profit & Loss Report">
                                    <td class="bs-sub-row"><i class="fas fa-user-shield text-success me-2"></i>Owner's Capital &amp; Retained Earnings <i class="fas fa-arrow-up-right-from-square bs-link-icon"></i></td>
                                    <td class="bs-amount text-success" id="lblEquity">Rs 0.00</td>
                                </tr>
                                <tr class="bs-subtotal-row">
                                    <td class="fw-bold text-dark">Total Owner's Equity</td>
                                    <td class="bs-amount text-success fs-6" id="lblEquityTotal">Rs 0.00</td>
                                </tr>
                            </tbody>
                        </table>

                        {{-- TRADE MARGIN & P&L REFERENCE --}}
                        <div class="bs-section-title d-flex justify-content-between align-items-center mt-3">
                            <span><i class="fas fa-chart-line text-primary me-1"></i>Trade Margin &amp; P&amp;L Reference</span>
                            <span class="text-muted" style="font-size: 10px;">Informational</span>
                        </div>

                        <table class="bs-table">
                            <tbody>
                                <tr class="bs-clickable-row" onclick="window.open('{{ route('report.discount_reconciliation') }}', '_blank')" title="Click to view Discount Reconciliation">
                                    <td class="bs-sub-row"><i class="fas fa-coins text-primary me-2"></i>Total Trade Value (Purchases)</td>
                                    <td class="bs-amount text-dark" id="lblEqTradeValue">Rs 0.00</td>
                                </tr>
                                <tr>
                                    <td class="bs-sub-row"><i class="fas fa-tag me-2" style="color:#7e22ce;"></i>Own Margin Pool</td>
                                    <td class="bs-amount text-muted" id="lblEqOurMargin">Rs 0.00</td>
                                </tr>
                                <tr>
                                    <td class="bs-sub-row"><i class="fas fa-cart-shopping text-info me-2"></i>Total Sales (Posted)</td>
                                    <td class="bs-amount text-info" id="lblEqSalesTotal">Rs 0.00</td>
                                </tr>
                                <tr>
                                    <td class="bs-sub-row"><i class="fas fa-receipt text-danger me-2"></i>Less: Operating Expenses</td>
                                    <td class="bs-amount text-danger" id="lblEqExpenses">Rs 0.00</td>
                                </tr>
                                <tr style="background: #f0fdf4;">
                                    <td class="bs-sub-row fw-bold text-success"><i class="fas fa-chart-line text-success me-2"></i>Net Trade Margin Profit</td>
                                    <td class="bs-amount fw-bold text-success" id="lblEqNetTradeProfit">Rs 0.00</td>
                                </tr>
                            </tbody>
                        </table>

                    </div>

                    {{-- LIABILITIES & EQUITY GRAND TOTAL BANNER --}}
                    <div class="statement-footer-banner">
                        <span>TOTAL LIABILITIES & EQUITY</span>
                        <span class="text-success fs-5" id="lblLiabEquityGrandTotal">Rs 0.00</span>
                    </div>
                </div>
            </div>

        </div>

        {{-- DISCOUNTS & COMPANY CLAIMS ANALYSIS SECTION --}}
        <div class="card border-0 shadow-sm mt-3" id="secDiscountsAnalysis" style="border-radius: 12px; border: 1px solid #e2e8f0; background: #ffffff;">
            <div class="statement-header" style="background: #1e293b; border-bottom: 3px solid #8b5cf6;">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-tags fs-5 me-2" style="color: #c084fc;"></i>
                    <h6 class="text-white mb-0 fw-bold">Discounts & Company Claims Analysis (ڈسکاؤنٹ اور کمپنی کلیمز کی تفصیل)</h6>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-light btn-xs px-2 py-1" onclick="openCompDiscLedger()" title="Open Company Discount Ledger in new tab" style="font-size: 11px; border-radius: 6px;">
                        <i class="fas fa-book-open me-1"></i> کمپنی لیجر کھولیں <i class="fas fa-arrow-up-right-from-square ms-1" style="font-size: 9px;"></i>
                    </button>
                    <span class="badge" style="background: rgba(192, 132, 252, 0.2); color: #c084fc; border: 1px solid rgba(192, 132, 252, 0.4);">
                        Trade & Margin Tracking
                    </span>
                </div>
            </div>

            <div class="card-body p-3">
                <div class="row g-2 mb-3">
                    {{-- 1. Humara Discount (Asset) --}}
                    <div class="col-12 col-md-3">
                        <div class="p-3 rounded-3 border h-100" style="background: #faf5ff; border-color: #e9d5ff !important;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold text-uppercase" style="font-size: 11px; color: #7e22ce;">Our Margin (Asset)</span>
                                <i class="fas fa-tag fs-6" style="color: #a855f7;"></i>
                            </div>
                            <div class="fs-5 fw-bold font-monospace" style="color: #6b21a8;" id="cardOurDiscount">Rs 0.00</div>
                            <div class="text-muted small mt-1" style="font-size: 10.5px;">
                                <i class="fas fa-check-circle text-success me-1"></i>ہمارا ڈسکاؤنٹ / مارجن (Asset)
                            </div>
                        </div>
                    </div>

                    {{-- 2. Customer Discount Liability --}}
                    <div class="col-12 col-md-3">
                        <div class="p-3 rounded-3 border h-100 bs-clickable-pill" onclick="openCompDiscLedger()" style="background: #fffbeb; border-color: #fde68a !important;" title="Click to view Company Discount Ledger">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold text-uppercase" style="font-size: 11px; color: #b45309;">Customer Discount (Liab)</span>
                                <i class="fas fa-users fs-6" style="color: #f59e0b;"></i>
                            </div>
                            <div class="fs-5 fw-bold font-monospace" style="color: #b45309;" id="cardCompCustDiscount">Rs 0.00</div>
                            <div class="text-muted small mt-1" style="font-size: 10.5px;">
                                <i class="fas fa-receipt text-warning me-1"></i>Sales Passed: <span id="cardCustSalesDiscount" class="fw-bold">Rs 0.00</span>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Return / Expiry & Custom Claims Liability --}}
                    <div class="col-12 col-md-3">
                        <div class="p-3 rounded-3 border h-100 bs-clickable-pill" onclick="window.open('{{ route('report.discount_reconciliation') }}', '_blank')" style="background: #fef2f2; border-color: #fecaca !important;" title="Click to view Return & Custom Claims Breakdown">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold text-uppercase" style="font-size: 11px; color: #b91c1c;">Return / Claims (Liab)</span>
                                <i class="fas fa-rotate-left fs-6" style="color: #ef4444;"></i>
                            </div>
                            <div class="fs-5 fw-bold font-monospace" style="color: #991b1b;" id="cardReturnClaims">Rs 0.00</div>
                            <div class="text-muted small mt-1" style="font-size: 10.5px;">
                                <i class="fas fa-shield-halved text-danger me-1"></i>ریٹرن / ایکسپائری / کسٹم کلیمز (Liability)
                            </div>
                        </div>
                    </div>

                    {{-- 4. Net Trade Margin Profit --}}
                    <div class="col-12 col-md-3">
                        <div class="p-3 rounded-3 border h-100 bs-clickable-pill" onclick="window.open('{{ route('report.discount_reconciliation') }}', '_blank')" style="background: #f0fdf4; border-color: #bbf7d0 !important;" title="Net Profit = Our Margin (Asset) - Operating Expenses">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold text-uppercase" style="font-size: 11px; color: #15803d;">Net Profit (Trade Margin)</span>
                                <i class="fas fa-chart-line fs-6" style="color: #22c55e;"></i>
                            </div>
                            <div class="fs-5 fw-bold font-monospace text-success" id="cardNetTradeProfit">Rs 0.00</div>
                            <div class="text-muted small mt-1" style="font-size: 10.5px;">
                                <i class="fas fa-calculator text-success me-1"></i>Our Margin - Expenses (Not Purchase Price)
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Purchases with Discounts Breakdown Table --}}
                <div class="border rounded-3 overflow-hidden">
                    <div class="d-flex align-items-center justify-content-between p-2 px-3 bg-light border-bottom">
                        <span class="fw-bold text-dark small">
                            <i class="fas fa-list-check text-primary me-1"></i>Purchase Invoices Split (Trade Value &rarr; Our Asset vs Customer &amp; Return Liabilities)
                        </span>
                        <a href="{{ route('Purchase.home') }}" target="_blank" class="text-primary text-decoration-none small fw-semibold">
                            View All Purchases <i class="fas fa-arrow-up-right-from-square ms-1" style="font-size: 9.5px;"></i>
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Invoice #</th>
                                    <th>Date</th>
                                    <th>Vendor</th>
                                    <th class="text-end">Trade Value</th>
                                    <th class="text-end">Overall Disc</th>
                                    <th class="text-end" style="color: #7e22ce;">Our Margin (Asset)</th>
                                    <th class="text-end" style="color: #b45309;">Customer (Liab)</th>
                                    <th class="text-end" style="color: #b91c1c;">Return / Claims (Liab)</th>
                                    <th class="text-end text-primary pe-3">Net Payable</th>
                                </tr>
                            </thead>
                            <tbody id="purchasesDiscountsTableBody">
                                {{-- Dynamically Loaded Purchases --}}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection

@section('js')
<script>
    let currentCompDiscAccId = 'company-discount';
    function openCompDiscLedger() {
        let url = currentCompDiscAccId ? `{{ url('/accounts') }}/${currentCompDiscAccId}/ledger` : `{{ url('/accounts/company-discount/ledger') }}`;
        window.open(url, '_blank');
    }

    $(document).ready(function() {
        
        // Sync Date Inputs between Desktop & Mobile
        $('.bsDateInput').on('change', function() {
            $('.bsDateInput').val($(this).val());
        });

        $('.btn-bs-preset').on('click', function() {
            const preset = $(this).data('preset');
            const now = new Date();
            const year = now.getFullYear();
            const month = now.getMonth();

            if (preset === 'today') {
                $('.bsDateInput').val(now.toISOString().split('T')[0]);
            } else if (preset === 'this_month') {
                const lastDay = new Date(year, month + 1, 0).getDate();
                const mStr = String(month + 1).padStart(2, '0');
                $('.bsDateInput').val(`${year}-${mStr}-${String(lastDay).padStart(2, '0')}`);
            } else if (preset === 'last_month') {
                const prevMonth = new Date(year, month, 0);
                const pYear = prevMonth.getFullYear();
                const pMonth = prevMonth.getMonth() + 1;
                const pLastDay = prevMonth.getDate();
                $('.bsDateInput').val(`${pYear}-${String(pMonth).padStart(2, '0')}-${String(pLastDay).padStart(2, '0')}`);
            } else if (preset === 'year_end') {
                $('.bsDateInput').val(`${year}-12-31`);
            }
            loadData();
        });

        function fmt(n) {
            let val = parseFloat(n || 0);
            return 'Rs ' + val.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }

        function loadData() {
            let date = $(".bsDateInput").val() || '{{ date("Y-m-d") }}';
            
            $("#loader").show();
            $("#bsContent").hide();

            $.get("{{ route('report.balance_sheet.fetch') }}", { date: date }, function(res) {
                $("#loader").hide();
                $("#bsContent").show();
                
                if (res.date) {
                    $("#reportDateBadge").text("As of " + res.date);
                }

                // 1. Assets Calculation & Render
                let cbHtml = '';
                if (res.assets && res.assets.cash_bank && res.assets.cash_bank.length > 0) {
                    res.assets.cash_bank.forEach(a => {
                        let icon = a.name.toLowerCase().includes('bank') ? 'fa-building-columns text-primary' : 'fa-money-bill-1 text-success';
                        let url = a.id ? `{{ url('/accounts') }}/${a.id}/ledger` : `{{ route('view_all') }}`;
                        cbHtml += `<tr class="bs-clickable-row" onclick="window.open('${url}', '_blank')" title="Click to view Account Ledger">
                            <td class="bs-sub-row"><i class="fa-solid ${icon} me-2"></i>${a.name} <i class="fas fa-arrow-up-right-from-square bs-link-icon"></i></td>
                            <td class="bs-amount text-dark">${fmt(a.balance)}</td>
                        </tr>`;
                    });
                } else {
                    cbHtml = `<tr><td class="bs-sub-row text-muted italic" colspan="2">No cash/bank accounts found.</td></tr>`;
                }
                $("#cashBankRows").html(cbHtml);

                let receivables = res.assets ? (res.assets.receivables || 0) : 0;
                let inventory = res.assets ? (res.assets.inventory || 0) : 0;
                let ourDiscAsset = res.assets ? (res.assets.our_discount_asset || 0) : 0;
                let currentAssetsTotal = res.assets ? (res.assets.current_total || 0) : 0;
                let fixedAssetsTotal = res.assets ? (res.assets.fixed_total || 0) : 0;
                let assetsTotal = res.assets ? (res.assets.total || 0) : 0;

                $("#lblReceivables").text(fmt(receivables));
                $("#lblInventory").text(fmt(inventory));
                $("#lblOurDiscountAsset").text(fmt(ourDiscAsset));
                $("#lblCurrentAssetsTotal").text(fmt(currentAssetsTotal));
                $("#lblFixedAssetsTotal").text(fmt(fixedAssetsTotal));
                $("#lblAssetsGrandTotal").text(fmt(assetsTotal));

                // 2. Liabilities & Equity Calculation & Render
                let payables = res.liabilities ? (res.liabilities.payables || 0) : 0;
                let custDiscLiab = res.liabilities ? (res.liabilities.customer_discount_liability || 0) : 0;
                let retClaimsLiab = res.liabilities ? (res.liabilities.return_claims_liability || 0) : 0;
                let customHeads = res.liabilities ? (res.liabilities.custom_heads_breakdown || []) : [];
                let liabTotal = res.liabilities ? (res.liabilities.current_total || 0) : 0;
                let equity = res.liabilities ? (res.liabilities.equity || 0) : 0;
                let liabEquityTotal = res.liabilities ? (res.liabilities.total || 0) : 0;

                $("#lblPayables").text(fmt(payables));
                $("#lblCustomerDiscLiability").text(fmt(custDiscLiab));
                $("#lblReturnClaimsLiability").text(fmt(retClaimsLiab));
                if (retClaimsLiab > 0 && customHeads.length > 0) {
                    let hHtml = '';
                    customHeads.forEach(ch => {
                        hHtml += `<span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 9.5px;">${ch.head}: ${fmt(ch.amount)}</span>`;
                    });
                    $("#customHeadsBadges").html(hHtml);
                } else {
                    $("#customHeadsBadges").html('');
                }

                $("#lblLiabTotal").text(fmt(liabTotal));
                $("#lblEquity").text(fmt(equity));
                $("#lblEquityTotal").text(fmt(equity));
                $("#lblLiabEquityGrandTotal").text(fmt(liabEquityTotal));

                // Trade Margin Profit Summary in Equity Section
                if (res.trade_profit) {
                    $("#lblEqTradeValue").text(fmt(res.trade_profit.total_trade_value));
                    $("#lblEqOurMargin").text(fmt(res.trade_profit.our_margin_asset));
                    $("#lblEqSalesTotal").text(fmt(res.trade_profit.total_sales_net));
                    $("#lblEqExpenses").text(fmt(res.trade_profit.total_expenses));
                    $("#lblEqNetTradeProfit").text(fmt(res.trade_profit.net_trade_profit));
                    $("#cardNetTradeProfit").text(fmt(res.trade_profit.net_trade_profit));
                }

                // 3. Update Stat Pills (Desktop & Mobile)
                $("#pillAssets, #mobPillAssets").text(fmt(assetsTotal));
                $("#pillLiabilities, #mobPillLiabilities").text(fmt(liabTotal));
                $("#pillEquity, #mobPillEquity").text(fmt(equity));

                // 4. Discounts & Company Claims Summary Update
                if (res.discounts_summary) {
                    let ds = res.discounts_summary;
                    currentCompDiscAccId = ds.company_discount_account_id || 6;

                    $("#pillOurDiscount, #cardOurDiscount, #mobPillOurDiscount").text(fmt(ds.our_discount));
                    $("#pillCompanyDiscount, #mobPillCompanyDiscount").text(fmt(ds.company_discount_customers));
                    $("#cardCompCustDiscount").text(fmt(ds.customer_discount_liability));
                    $("#cardCustSalesDiscount").text(fmt(ds.customer_sales_discount));
                    $("#cardReturnClaims").text(fmt(ds.return_claims_liability));

                    // Populate purchases breakdown table
                    let pRows = '';
                    if (ds.purchases_with_discounts && ds.purchases_with_discounts.length > 0) {
                        ds.purchases_with_discounts.forEach(p => {
                            let invUrl = `{{ url('/purchase') }}/${p.id}/invoice`;
                            let tVal = parseFloat(p.total_trade_value || 0);
                            let overallD = parseFloat(p.discount || 0);
                            let ourD = parseFloat(p.our_disc_amount || 0);
                            let custD = parseFloat(p.customer_disc_amount || 0);
                            let retD = parseFloat(p.return_claims_amount || 0);
                            let netAmt = parseFloat(p.net_amount || 0);

                            pRows += `<tr class="bs-clickable-row" onclick="window.open('${invUrl}', '_blank')" title="Click to view Purchase Invoice #${p.invoice_no}">
                                <td class="ps-3 font-monospace">
                                    <span class="fw-bold text-primary">
                                        ${p.invoice_no || ('#' + p.id)} <i class="fas fa-arrow-up-right-from-square" style="font-size: 8.5px;"></i>
                                    </span>
                                </td>
                                <td>${p.purchase_date ? p.purchase_date.split('T')[0] : '—'}</td>
                                <td class="fw-semibold text-dark">${p.vendor_name || '—'}</td>
                                <td class="text-end font-monospace">${fmt(tVal)}</td>
                                <td class="text-end font-monospace text-muted">${overallD > 0 ? fmt(overallD) : '—'}</td>
                                <td class="text-end font-monospace fw-bold" style="color: #7e22ce;">${ourD > 0 ? fmt(ourD) : '—'}</td>
                                <td class="text-end font-monospace fw-bold" style="color: #b45309;">${custD > 0 ? fmt(custD) : '—'}</td>
                                <td class="text-end font-monospace fw-bold" style="color: #b91c1c;">${retD > 0 ? fmt(retD) : '—'}</td>
                                <td class="text-end font-monospace fw-bold text-primary pe-3">${fmt(netAmt)}</td>
                            </tr>`;
                        });
                    } else {
                        pRows = `<tr><td colspan="9" class="text-center py-3 text-muted">No discounted purchases found up to this date.</td></tr>`;
                    }
                    $("#purchasesDiscountsTableBody").html(pRows);
                }

                // Equation Status Check (Assets = Liabilities + Equity)
                let diff = Math.abs(assetsTotal - liabEquityTotal);
                if (diff < 0.01) {
                    $("#pillStatus, #mobPillStatus").html('<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fas fa-check-circle me-1"></i>Balanced</span>');
                } else {
                    $("#pillStatus, #mobPillStatus").html('<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="fas fa-exclamation-triangle me-1"></i>Unbalanced</span>');
                }
            });
        }

        $(".btnGenerateTrigger").click(function() {
            loadData();
        });

        $(".btnResetTrigger").click(function() {
            let today = '{{ date("Y-m-d") }}';
            $(".bsDateInput").val(today);
            loadData();
        });

        $(".btnPrintReport").click(function() {
            window.print();
        });

        // Load statement on page load
        loadData();
    });
</script>
@endsection
