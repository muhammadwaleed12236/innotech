@extends('admin_panel.layout.app')

@section('content')
<style>
    .tax-report-wrap {
        padding: 18px 22px;
    }
    .tax-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .tax-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        height: 100%;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .tax-kpi-label {
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
    }
    .tax-kpi-val {
        font-size: 1.45rem;
        font-weight: 800;
        margin: 4px 0 2px;
        font-variant-numeric: tabular-nums;
    }
    .tax-table thead th {
        background: #f8fafc;
        color: #334155;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
        vertical-align: middle;
        padding: 9px 10px;
        border-bottom: 2px solid #e2e8f0;
    }
    .tax-table tbody td {
        vertical-align: middle;
        padding: 8px 10px;
        font-size: 0.84rem;
        font-variant-numeric: tabular-nums;
    }
    .tax-table tfoot td {
        background: #f1f5f9;
        font-weight: 800;
        font-size: 0.85rem;
        padding: 9px 10px;
        border-top: 2px solid #cbd5e1;
        font-variant-numeric: tabular-nums;
    }
    .tax-tabs .nav-link {
        font-weight: 600;
        font-size: 0.86rem;
        color: #475569;
        border-radius: 8px 8px 0 0;
        padding: 10px 16px;
    }
    .tax-tabs .nav-link.active {
        color: #0d6efd;
        background: #ffffff;
        border-color: #e2e8f0 #e2e8f0 #ffffff;
    }
    @media print {
        .no-print { display: none !important; }
        .tax-card, .tax-kpi-card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
    }
</style>

<div class="main-content">
    <div class="main-content-inner">
        <div class="container-fluid tax-report-wrap">

            <!-- Header -->
            <div class="tax-card p-3 mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h4 class="mb-0 fw-bold text-dark">
                            <i class="fas fa-balance-scale text-primary me-2"></i> Tax Report (Purchase vs Sale)
                        </h4>
                        <small class="text-muted">Taxation-wise (3rd Schedule / Non-3rd Schedule / Reduced Rate / Exempt), Item-wise, Client-wise &amp; Invoice-wise analysis.</small>
                    </div>
                    <div class="d-flex gap-2 no-print">
                        <button type="button" class="btn btn-outline-success btn-sm fw-semibold" id="btnExportTaxCsv">
                            <i class="fas fa-file-csv me-1"></i> Export CSV
                        </button>
                        <button type="button" class="btn btn-outline-dark btn-sm fw-semibold" onclick="window.print()">
                            <i class="fas fa-print me-1"></i> Print
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="tax-card p-3 mb-3 no-print">
                <form id="taxFilterForm" class="row g-2 align-items-end">
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Start Date</label>
                        <input type="date" id="taxStartDate" class="form-control form-control-sm" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">End Date</label>
                        <input type="date" id="taxEndDate" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Status Scope</label>
                        <select id="taxStatusMode" class="form-select form-select-sm form-control form-control-sm">
                            <option value="posted" selected>Posted / Approved Only</option>
                            <option value="all">All (Include Draft / Booked)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Vendor (Purchase)</label>
                        <select id="taxVendorId" class="form-select form-select-sm form-control form-control-sm">
                            <option value="">All Vendors</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}">{{ $v->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Customer (Sale)</label>
                        <select id="taxCustomerId" class="form-select form-select-sm form-control form-control-sm">
                            <option value="">All Customers</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->customer_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($branches->isNotEmpty())
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Branch</label>
                        <select id="taxBranchId" class="form-select form-select-sm form-control form-control-sm">
                            <option value="">All Branches</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="col-12 col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold" id="btnFetchTaxReport">
                            <i class="fas fa-sync-alt me-1"></i> Generate Report
                        </button>
                    </div>
                </form>
            </div>

            <!-- Loading -->
            <div id="taxReportLoading" class="text-center py-5 d-none">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="text-muted small mt-2 mb-0">Calculating Taxation-wise, Item-wise &amp; Client-wise taxes...</p>
            </div>

            <!-- Content -->
            <div id="taxReportBody">
                <!-- KPI Cards -->
                <div class="row g-3 mb-3">
                    <div class="col-6 col-xl-3">
                        <div class="tax-kpi-card">
                            <div class="tax-kpi-label">Purchase Tax Paid (Input)</div>
                            <div class="tax-kpi-val text-danger" id="kpiPurchaseTotalTax">Rs. 0.00</div>
                            <small class="text-muted" id="kpiPurchaseBreak">GST: 0.00 | WHT: 0.00</small>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="tax-kpi-card">
                            <div class="tax-kpi-label">Sale Tax Charged (Output)</div>
                            <div class="tax-kpi-val text-success" id="kpiSaleTotalTax">Rs. 0.00</div>
                            <small class="text-muted" id="kpiSaleBreak">GST/MRP/4%: 0.00 | 236H: 0.00</small>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="tax-kpi-card">
                            <div class="tax-kpi-label">Net GST Difference (Sale - Purchase)</div>
                            <div class="tax-kpi-val text-primary" id="kpiNetGstDiff">Rs. 0.00</div>
                            <small class="text-muted">Sales Tax vs Purchase GST</small>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="tax-kpi-card">
                            <div class="tax-kpi-label">Net Total Tax Liability</div>
                            <div class="tax-kpi-val text-dark" id="kpiNetTotalDiff">Rs. 0.00</div>
                            <small class="fw-semibold" id="kpiNetPositionBadge">-</small>
                        </div>
                    </div>
                </div>

                <!-- Taxation-Wise Breakdown (3rd Schedule, Non-3rd Schedule, Reduced Rate, Exempt) -->
                <div class="tax-card mb-3 overflow-hidden">
                    <div class="px-3 py-2 border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="fas fa-layer-group text-primary me-1"></i> Taxation-Wise Breakdown (3rd Schedule / Non-3rd Schedule / Reduced Rate / Exempt)
                        </h6>
                        <small class="text-muted" id="taxDateRangeLabel"></small>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered tax-table mb-0">
                            <thead>
                                <tr>
                                    <th>Taxation Category</th>
                                    <th class="text-end">Purchase Taxable Value</th>
                                    <th class="text-end">Purchase GST Paid</th>
                                    <th class="text-end">Sale Taxable Value</th>
                                    <th class="text-end">Sale GST Charged</th>
                                    <th class="text-end">Difference (Sale - Purchase)</th>
                                </tr>
                            </thead>
                            <tbody id="taxationSummaryBody"></tbody>
                            <tfoot id="taxationSummaryFoot"></tfoot>
                        </table>
                    </div>
                </div>

                <!-- Detailed Tabs -->
                <ul class="nav nav-tabs tax-tabs no-print" id="taxDetailTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-itemwise-btn" data-bs-toggle="tab" data-bs-target="#tab-itemwise" data-toggle="tab" data-target="#tab-itemwise" type="button" role="tab">
                            <i class="fas fa-boxes me-1"></i> Item-Wise (Purchase vs Sale Tax)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-clientwise-btn" data-bs-toggle="tab" data-bs-target="#tab-clientwise" data-bs-target="#tab-clientwise" data-toggle="tab" data-target="#tab-clientwise" type="button" role="tab">
                            <i class="fas fa-users me-1"></i> Client-Wise (Sale Tax Detail)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-invoices-btn" data-bs-toggle="tab" data-bs-target="#tab-invoices" data-toggle="tab" data-target="#tab-invoices" type="button" role="tab">
                            <i class="fas fa-file-invoice me-1"></i> Invoice-Wise (Purchase &amp; Sale)
                        </button>
                    </li>
                </ul>

                <div class="tab-content tax-card border-top-0 p-3" style="border-radius: 0 0 12px 12px;">
                    <!-- Tab 1: Item-Wise Purchase vs Sale Tax -->
                    <div class="tab-pane fade show active" id="tab-itemwise" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <small class="text-muted">Compares <b>Purchase Tax (matched to Sold Qty)</b> vs <b>Sale Tax Charged</b> per item &amp; per unit.</small>
                            <div class="d-flex align-items-center gap-3">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="chkOnlySoldItems" checked>
                                    <label class="form-check-label small fw-bold text-dark" for="chkOnlySoldItems">Only Sold Items</label>
                                </div>
                                <span class="badge bg-primary text-white" id="itemCountBadge">0 Items</span>
                            </div>
                        </div>
                        <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                            <table class="table table-hover table-bordered tax-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Taxation Type</th>
                                        <th class="text-end">Sold Qty</th>
                                        <th class="text-end">Pur Tax / Unit</th>
                                        <th class="text-end">Pur Tax (Sold Qty)</th>
                                        <th class="text-end">Sale Taxable Val</th>
                                        <th class="text-end">Sale Tax / Unit</th>
                                        <th class="text-end">Sale Tax Charged</th>
                                        <th class="text-end">Diff / Unit</th>
                                        <th class="text-end">Net Tax Diff</th>
                                    </tr>
                                </thead>
                                <tbody id="itemWiseBody"></tbody>
                                <tfoot id="itemWiseFoot"></tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 2: Client-Wise Sale Tax -->
                    <div class="tab-pane fade" id="tab-clientwise" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted">Customer-wise breakdown of Taxable Value and taxes charged on Sales.</small>
                            <span class="badge bg-success text-white" id="clientCountBadge">0 Clients</span>
                        </div>
                        <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                            <table class="table table-hover table-bordered tax-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Customer / Client</th>
                                        <th class="text-center">Filer</th>
                                        <th class="text-center">Invoices</th>
                                        <th class="text-end">Taxable Value</th>
                                        <th class="text-end">S.Tax</th>
                                        <th class="text-end">MRP Tax</th>
                                        <th class="text-end">4% Further</th>
                                        <th class="text-end">236H Adv</th>
                                        <th class="text-end">Total Tax</th>
                                        <th class="text-end">Net Sales</th>
                                    </tr>
                                </thead>
                                <tbody id="clientWiseBody"></tbody>
                                <tfoot id="clientWiseFoot"></tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Tab 3: Invoice-Wise -->
                    <div class="tab-pane fade" id="tab-invoices" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-12 col-xl-6">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0 fw-bold text-danger"><i class="fas fa-shopping-cart me-1"></i> Purchase Invoices</h6>
                                    <span class="badge bg-danger text-white" id="purchaseCountBadge">0 Invoices</span>
                                </div>
                                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                    <table class="table table-hover table-bordered tax-table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Invoice #</th>
                                                <th>Date</th>
                                                <th>Vendor</th>
                                                <th class="text-end">Taxable Val</th>
                                                <th class="text-end">GST</th>
                                                <th class="text-end">WHT</th>
                                                <th class="text-end">Total Tax</th>
                                            </tr>
                                        </thead>
                                        <tbody id="purchaseTaxTableBody"></tbody>
                                        <tfoot id="purchaseTaxTableFoot"></tfoot>
                                    </table>
                                </div>
                            </div>
                            <div class="col-12 col-xl-6">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="mb-0 fw-bold text-success"><i class="fas fa-cash-register me-1"></i> Sale Invoices</h6>
                                    <span class="badge bg-success text-white" id="saleCountBadge">0 Invoices</span>
                                </div>
                                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                    <table class="table table-hover table-bordered tax-table mb-0">
                                        <thead>
                                            <tr>
                                                <th>Invoice #</th>
                                                <th>Date</th>
                                                <th>Customer</th>
                                                <th class="text-end">Taxable Val</th>
                                                <th class="text-end">S.Tax</th>
                                                <th class="text-end">MRP</th>
                                                <th class="text-end">4%</th>
                                                <th class="text-end">236H</th>
                                                <th class="text-end">Total Tax</th>
                                            </tr>
                                        </thead>
                                        <tbody id="saleTaxTableBody"></tbody>
                                        <tfoot id="saleTaxTableFoot"></tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let lastReportData = null;

    function fmt(n) {
        return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function loadTaxReport() {
        const params = {
            start_date: $('#taxStartDate').val(),
            end_date: $('#taxEndDate').val(),
            status_mode: $('#taxStatusMode').val(),
            vendor_id: $('#taxVendorId').val(),
            customer_id: $('#taxCustomerId').val(),
            branch_id: $('#taxBranchId').length ? $('#taxBranchId').val() : ''
        };

        $('#taxReportLoading').removeClass('d-none');
        $('#taxReportBody').addClass('opacity-50');

        $.get("{{ route('report.tax.fetch') }}", params, function(res) {
            $('#taxReportLoading').addClass('d-none');
            $('#taxReportBody').removeClass('opacity-50');
            if (!res.ok) return;

            lastReportData = res;
            const p = res.purchase_totals;
            const s = res.sale_totals;
            const cmp = res.comparison;

            $('#taxDateRangeLabel').text(res.date_range + ' (' + p.count + ' Purchases, ' + s.count + ' Sales)');

            // KPIs
            $('#kpiPurchaseTotalTax').text('Rs. ' + fmt(p.total_tax));
            $('#kpiPurchaseBreak').text('GST: Rs. ' + fmt(p.total_gst) + ' | WHT: Rs. ' + fmt(p.wht_amount));

            $('#kpiSaleTotalTax').text('Rs. ' + fmt(s.total_tax));
            $('#kpiSaleBreak').text('GST/MRP/4%: Rs. ' + fmt(s.total_gst) + ' | 236H: Rs. ' + fmt(s.adv_tax));

            $('#kpiNetGstDiff')
                .text('Rs. ' + fmt(cmp.net_gst_diff))
                .removeClass('text-primary text-danger text-success')
                .addClass(cmp.net_gst_diff >= 0 ? 'text-danger' : 'text-success');

            $('#kpiNetTotalDiff').text('Rs. ' + fmt(cmp.net_total_tax_diff));
            if (cmp.net_total_tax_diff > 0) {
                $('#kpiNetPositionBadge').html('<span class="text-danger">Output > Input (Net Tax Payable)</span>');
            } else if (cmp.net_total_tax_diff < 0) {
                $('#kpiNetPositionBadge').html('<span class="text-success">Input > Output (Excess Tax Paid)</span>');
            } else {
                $('#kpiNetPositionBadge').html('<span class="text-muted">Balanced (0.00)</span>');
            }

            // 1. Taxation-Wise Breakdown
            let tHtml = '';
            let sumPurBase = 0, sumPurGst = 0, sumSalBase = 0, sumSalGst = 0, sumDiff = 0;
            const taxRows = res.taxation_summary || [];
            if (!taxRows.length) {
                tHtml = '<tr><td colspan="6" class="text-center text-muted py-3">No taxation data found.</td></tr>';
            } else {
                taxRows.forEach(r => {
                    sumPurBase += Number(r.pur_taxable_value || 0);
                    sumPurGst += Number(r.pur_gst || 0);
                    sumSalBase += Number(r.sale_taxable_value || 0);
                    sumSalGst += Number(r.sale_gst || 0);
                    sumDiff += Number(r.diff || 0);
                    const diffCls = r.diff > 0 ? 'text-danger' : (r.diff < 0 ? 'text-success' : '');
                    tHtml += `
                        <tr>
                            <td class="fw-bold">${esc(r.category)}</td>
                            <td class="text-end">${fmt(r.pur_taxable_value)}</td>
                            <td class="text-end text-danger fw-semibold">${fmt(r.pur_gst)}</td>
                            <td class="text-end">${fmt(r.sale_taxable_value)}</td>
                            <td class="text-end text-success fw-semibold">${fmt(r.sale_gst)}</td>
                            <td class="text-end fw-bold ${diffCls}">${fmt(r.diff)}</td>
                        </tr>
                    `;
                });
            }
            $('#taxationSummaryBody').html(tHtml);
            $('#taxationSummaryFoot').html(`
                <tr>
                    <td>Total GST (All Categories)</td>
                    <td class="text-end">${fmt(sumPurBase)}</td>
                    <td class="text-end text-danger">${fmt(sumPurGst)}</td>
                    <td class="text-end">${fmt(sumSalBase)}</td>
                    <td class="text-end text-success">${fmt(sumSalGst)}</td>
                    <td class="text-end ${sumDiff > 0 ? 'text-danger' : 'text-success'}">${fmt(sumDiff)}</td>
                </tr>
                <tr>
                    <td>Advance Income Tax / WHT (Purchase WHT vs Sale 236H)</td>
                    <td class="text-end">-</td>
                    <td class="text-end text-danger">${fmt(p.wht_amount)}</td>
                    <td class="text-end">-</td>
                    <td class="text-end text-success">${fmt(s.adv_tax)}</td>
                    <td class="text-end">${fmt(cmp.net_adv_wht_diff)}</td>
                </tr>
            `);

            // 2. Item-Wise Comparison (rendered via helper so Only Sold toggle works without re-fetching)
            renderItemWiseTable();

            // 3. Client-Wise Sale Tax
            const clients = res.client_wise || [];
            $('#clientCountBadge').text(clients.length + ' Clients');
            let cHtml = '';
            let cBase = 0, cSt = 0, cMrp = 0, cFur = 0, cAdv = 0, cTot = 0, cNet = 0;
            if (!clients.length) {
                cHtml = '<tr><td colspan="10" class="text-center text-muted py-4">No client sale records found.</td></tr>';
            } else {
                clients.forEach(c => {
                    cBase += Number(c.taxable_value || 0);
                    cSt += Number(c.sales_tax || 0);
                    cMrp += Number(c.mrp_tax || 0);
                    cFur += Number(c.further_tax || 0);
                    cAdv += Number(c.adv_tax || 0);
                    cTot += Number(c.total_tax || 0);
                    cNet += Number(c.net_amount || 0);
                    cHtml += `
                        <tr>
                            <td class="fw-semibold">${esc(c.customer_name)}</td>
                            <td class="text-center">${esc(c.filer_type)}</td>
                            <td class="text-center">${c.invoices}</td>
                            <td class="text-end">${fmt(c.taxable_value)}</td>
                            <td class="text-end">${fmt(c.sales_tax)}</td>
                            <td class="text-end">${fmt(c.mrp_tax)}</td>
                            <td class="text-end">${fmt(c.further_tax)}</td>
                            <td class="text-end">${fmt(c.adv_tax)}</td>
                            <td class="text-end fw-bold text-success">${fmt(c.total_tax)}</td>
                            <td class="text-end fw-semibold">${fmt(c.net_amount)}</td>
                        </tr>
                    `;
                });
            }
            $('#clientWiseBody').html(cHtml);
            $('#clientWiseFoot').html(`
                <tr>
                    <td colspan="3">Total (${clients.length} Clients)</td>
                    <td class="text-end">${fmt(cBase)}</td>
                    <td class="text-end">${fmt(cSt)}</td>
                    <td class="text-end">${fmt(cMrp)}</td>
                    <td class="text-end">${fmt(cFur)}</td>
                    <td class="text-end">${fmt(cAdv)}</td>
                    <td class="text-end text-success">${fmt(cTot)}</td>
                    <td class="text-end">${fmt(cNet)}</td>
                </tr>
            `);

            // 4. Purchase Invoices
            $('#purchaseCountBadge').text(p.count + ' Invoices');
            let pHtml = '';
            if (!res.purchases.length) {
                pHtml = '<tr><td colspan="7" class="text-center text-muted py-4">No purchase records found.</td></tr>';
            } else {
                res.purchases.forEach(row => {
                    pHtml += `
                        <tr>
                            <td><a href="${esc(row.invoice_url)}" target="_blank" class="fw-bold text-primary text-decoration-none">${esc(row.invoice_no)}</a></td>
                            <td>${esc(row.date)}</td>
                            <td>${esc(row.vendor_name)}</td>
                            <td class="text-end">${fmt(row.taxable_value)}</td>
                            <td class="text-end">${fmt(row.total_gst)}</td>
                            <td class="text-end">${fmt(row.wht_amount)}</td>
                            <td class="text-end fw-bold text-danger">${fmt(row.total_tax)}</td>
                        </tr>
                    `;
                });
            }
            $('#purchaseTaxTableBody').html(pHtml);
            $('#purchaseTaxTableFoot').html(`
                <tr>
                    <td colspan="3">Total (${p.count})</td>
                    <td class="text-end">${fmt(p.taxable_value)}</td>
                    <td class="text-end">${fmt(p.total_gst)}</td>
                    <td class="text-end">${fmt(p.wht_amount)}</td>
                    <td class="text-end text-danger">${fmt(p.total_tax)}</td>
                </tr>
            `);

            // 5. Sale Invoices
            $('#saleCountBadge').text(s.count + ' Invoices');
            let sHtml = '';
            if (!res.sales.length) {
                sHtml = '<tr><td colspan="9" class="text-center text-muted py-4">No sale records found.</td></tr>';
            } else {
                res.sales.forEach(row => {
                    sHtml += `
                        <tr>
                            <td><a href="${esc(row.invoice_url)}" target="_blank" class="fw-bold text-primary text-decoration-none">${esc(row.invoice_no)}</a></td>
                            <td>${esc(row.date)}</td>
                            <td>${esc(row.customer_name)}</td>
                            <td class="text-end">${fmt(row.taxable_value)}</td>
                            <td class="text-end">${fmt(row.sales_tax)}</td>
                            <td class="text-end">${fmt(row.mrp_tax)}</td>
                            <td class="text-end">${fmt(row.further_tax)}</td>
                            <td class="text-end">${fmt(row.adv_tax)}</td>
                            <td class="text-end fw-bold text-success">${fmt(row.total_tax)}</td>
                        </tr>
                    `;
                });
            }
            $('#saleTaxTableBody').html(sHtml);
            $('#saleTaxTableFoot').html(`
                <tr>
                    <td colspan="3">Total (${s.count})</td>
                    <td class="text-end">${fmt(s.taxable_value)}</td>
                    <td class="text-end">${fmt(s.sales_tax)}</td>
                    <td class="text-end">${fmt(s.mrp_tax)}</td>
                    <td class="text-end">${fmt(s.further_tax)}</td>
                    <td class="text-end">${fmt(s.adv_tax)}</td>
                    <td class="text-end text-success">${fmt(s.total_tax)}</td>
                </tr>
            `);
        });
    }

    function renderItemWiseTable() {
        if (!lastReportData) return;
        const onlySold = $('#chkOnlySoldItems').is(':checked');
        const allItems = lastReportData.item_wise || [];
        const items = onlySold ? allItems.filter(it => Number(it.sale_qty || 0) > 0) : allItems;

        $('#itemCountBadge').text(items.length + ' Items');
        let iHtml = '';
        let sumMatchedPurTax = 0, sumSalBase = 0, sumSalTax = 0, sumDiff = 0;

        if (!items.length) {
            iHtml = '<tr><td colspan="10" class="text-center text-muted py-4">No matching items found.</td></tr>';
        } else {
            items.forEach(it => {
                const mPurTax = Number(it.matched_pur_tax || 0);
                const sBase = Number(it.sale_taxable || 0);
                const sTax = Number(it.sale_tax || 0);
                const diff = Number(it.tax_diff || 0);
                const uDiff = Number(it.unit_tax_diff || 0);

                sumMatchedPurTax += mPurTax;
                sumSalBase += sBase;
                sumSalTax += sTax;
                sumDiff += diff;

                const dCls = diff > 0 ? 'text-danger' : (diff < 0 ? 'text-success' : '');
                const uCls = uDiff > 0 ? 'text-danger' : (uDiff < 0 ? 'text-success' : '');
                iHtml += `
                    <tr>
                        <td>
                            <div class="fw-semibold">${esc(it.item_name)}</div>
                            <small class="text-muted">${esc(it.item_code)} ${Number(it.pur_qty || 0) > 0 ? `(Pur Qty: ${Number(it.pur_qty)})` : '(Prev Purchase)'}</small>
                        </td>
                        <td><span class="badge bg-light text-dark border">${esc(it.tax_category)}</span></td>
                        <td class="text-end fw-semibold">${Number(it.sale_qty || 0)}</td>
                        <td class="text-end">${fmt(it.pur_tax_per_unit)}</td>
                        <td class="text-end text-danger fw-semibold">${fmt(mPurTax)}</td>
                        <td class="text-end">${fmt(sBase)}</td>
                        <td class="text-end">${fmt(it.sale_tax_per_unit)}</td>
                        <td class="text-end text-success fw-semibold">${fmt(sTax)}</td>
                        <td class="text-end fw-semibold ${uCls}">${uDiff > 0 ? '+' : ''}${fmt(uDiff)}</td>
                        <td class="text-end fw-bold ${dCls}">${diff > 0 ? '+' : ''}${fmt(diff)}</td>
                    </tr>
                `;
            });
        }
        $('#itemWiseBody').html(iHtml);
        $('#itemWiseFoot').html(`
            <tr>
                <td colspan="4">Total (${items.length} Items)</td>
                <td class="text-end text-danger">${fmt(sumMatchedPurTax)}</td>
                <td class="text-end">${fmt(sumSalBase)}</td>
                <td></td>
                <td class="text-end text-success">${fmt(sumSalTax)}</td>
                <td></td>
                <td class="text-end ${sumDiff > 0 ? 'text-danger' : 'text-success'}">${sumDiff > 0 ? '+' : ''}${fmt(sumDiff)}</td>
            </tr>
        `);
    }

    $(document).on('change', '#chkOnlySoldItems', renderItemWiseTable);

    $('#taxFilterForm').on('submit', function(e) {
        e.preventDefault();
        loadTaxReport();
    });

    $('#btnExportTaxCsv').on('click', function() {
        if (!lastReportData) return;
        const lines = [];
        lines.push(['Section', 'Name / Invoice', 'Taxation / Date', 'Party / Code', 'Taxable Value', 'GST / S.Tax', 'MRP Tax', '4% Further', 'Adv / WHT', 'Total Tax', 'Net / Diff'].join(','));
        (lastReportData.taxation_summary || []).forEach(r => {
            lines.push(['Taxation Summary', `"${r.category}"`, '', '', `Pur:${r.pur_taxable_value} / Sal:${r.sale_taxable_value}`, `Pur:${r.pur_gst} / Sal:${r.sale_gst}`, '', '', '', '', r.diff].join(','));
        });
        (lastReportData.item_wise || []).forEach(it => {
            lines.push(['Item Wise', `"${it.item_name}"`, `"${it.tax_category}"`, `"${it.item_code}"`, `Pur:${it.pur_taxable} / Sal:${it.sale_taxable}`, `Pur:${it.pur_tax} / Sal:${it.sale_st_mrp}`, '', it.sale_further, it.sale_adv, '', it.tax_diff].join(','));
        });
        (lastReportData.client_wise || []).forEach(c => {
            lines.push(['Client Wise', `"${c.customer_name}"`, `"${c.filer_type}"`, `Invoices:${c.invoices}`, c.taxable_value, c.sales_tax, c.mrp_tax, c.further_tax, c.adv_tax, c.total_tax, c.net_amount].join(','));
        });
        const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'tax_report_' + ($('#taxStartDate').val() || '') + '_to_' + ($('#taxEndDate').val() || '') + '.csv';
        a.click();
        URL.revokeObjectURL(url);
    });

    loadTaxReport();
});
</script>
@endsection
