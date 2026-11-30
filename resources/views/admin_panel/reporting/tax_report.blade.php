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
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
        vertical-align: middle;
        padding: 10px 12px;
        border-bottom: 2px solid #e2e8f0;
    }
    .tax-table tbody td {
        vertical-align: middle;
        padding: 9px 12px;
        font-size: 0.85rem;
        font-variant-numeric: tabular-nums;
    }
    .tax-table tfoot td {
        background: #f1f5f9;
        font-weight: 800;
        font-size: 0.86rem;
        padding: 10px 12px;
        border-top: 2px solid #cbd5e1;
        font-variant-numeric: tabular-nums;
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
                        <small class="text-muted">Compare input taxes paid on Purchases against output taxes charged to Customers on Sales.</small>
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
                <p class="text-muted small mt-2 mb-0">Calculating Purchase &amp; Sale taxes...</p>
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
                            <small class="text-muted" id="kpiNetGstLabel">Sales Tax vs Purchase GST</small>
                        </div>
                    </div>
                    <div class="col-6 col-xl-3">
                        <div class="tax-kpi-card">
                            <div class="tax-kpi-label">Net Total Tax Position</div>
                            <div class="tax-kpi-val text-dark" id="kpiNetTotalDiff">Rs. 0.00</div>
                            <small class="fw-semibold" id="kpiNetPositionBadge">-</small>
                        </div>
                    </div>
                </div>

                <!-- Summary Comparison Table -->
                <div class="tax-card mb-3 overflow-hidden">
                    <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-exchange-alt text-primary me-1"></i> Tax Comparison Summary</h6>
                        <small class="text-muted" id="taxDateRangeLabel"></small>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered tax-table mb-0">
                            <thead>
                                <tr>
                                    <th>Tax Head</th>
                                    <th class="text-end">Purchase Tax (Input / Paid)</th>
                                    <th class="text-end">Sale Tax (Output / Charged)</th>
                                    <th class="text-end">Difference (Sale - Purchase)</th>
                                </tr>
                            </thead>
                            <tbody id="taxComparisonBody"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Detail Tables: Purchase vs Sale -->
                <div class="row g-3">
                    <!-- Purchase Detail -->
                    <div class="col-12 col-xl-6">
                        <div class="tax-card overflow-hidden">
                            <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold text-danger"><i class="fas fa-shopping-cart me-1"></i> Purchase Taxes (Input)</h6>
                                <span class="badge bg-danger text-white" id="purchaseCountBadge">0 Invoices</span>
                            </div>
                            <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
                                <table class="table table-hover table-bordered tax-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Invoice #</th>
                                            <th>Date</th>
                                            <th>Vendor</th>
                                            <th class="text-end">Excl. GST</th>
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
                    </div>

                    <!-- Sale Detail -->
                    <div class="col-12 col-xl-6">
                        <div class="tax-card overflow-hidden">
                            <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                                <h6 class="mb-0 fw-bold text-success"><i class="fas fa-cash-register me-1"></i> Sale Taxes (Output)</h6>
                                <span class="badge bg-success text-white" id="saleCountBadge">0 Invoices</span>
                            </div>
                            <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
                                <table class="table table-hover table-bordered tax-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Invoice #</th>
                                            <th>Date</th>
                                            <th>Customer</th>
                                            <th class="text-end">S.Tax</th>
                                            <th class="text-end">MRP Tax</th>
                                            <th class="text-end">4% Tax</th>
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
                .addClass(cmp.net_gst_diff >= 0 ? 'text-success' : 'text-danger');

            $('#kpiNetTotalDiff').text('Rs. ' + fmt(cmp.net_total_tax_diff));
            if (cmp.net_total_tax_diff > 0) {
                $('#kpiNetPositionBadge').html('<span class="text-danger">Output Tax > Input Tax (Net Payable)</span>');
            } else if (cmp.net_total_tax_diff < 0) {
                $('#kpiNetPositionBadge').html('<span class="text-success">Input Tax > Output Tax (Excess Credit)</span>');
            } else {
                $('#kpiNetPositionBadge').html('<span class="text-muted">Balanced (0.00)</span>');
            }

            // Comparison Matrix
            const cmpRows = [
                {
                    label: 'Sales Tax / GST (Standard + Retail/MRP + 4% Further)',
                    pur: p.total_gst,
                    sal: s.total_gst,
                    diff: cmp.net_gst_diff
                },
                {
                    label: 'Advance Income Tax / WHT (Purchase WHT vs Sale 236H)',
                    pur: p.wht_amount,
                    sal: s.adv_tax,
                    diff: cmp.net_adv_wht_diff
                },
                {
                    label: 'Total Tax (GST + Advance Tax / WHT)',
                    pur: p.total_tax,
                    sal: s.total_tax,
                    diff: cmp.net_total_tax_diff,
                    bold: true
                }
            ];

            let cmpHtml = '';
            cmpRows.forEach(r => {
                const cls = r.bold ? 'table-light fw-bold' : '';
                const diffCls = r.diff >= 0 ? 'text-success' : 'text-danger';
                cmpHtml += `
                    <tr class="${cls}">
                        <td>${esc(r.label)}</td>
                        <td class="text-end text-danger">Rs. ${fmt(r.pur)}</td>
                        <td class="text-end text-success">Rs. ${fmt(r.sal)}</td>
                        <td class="text-end ${diffCls}">Rs. ${fmt(r.diff)}</td>
                    </tr>
                `;
            });
            $('#taxComparisonBody').html(cmpHtml);

            // Purchase Rows
            $('#purchaseCountBadge').text(p.count + ' Invoices');
            let pHtml = '';
            if (!res.purchases.length) {
                pHtml = '<tr><td colspan="7" class="text-center text-muted py-4">No purchase records found for selected filters.</td></tr>';
            } else {
                res.purchases.forEach(row => {
                    pHtml += `
                        <tr>
                            <td><a href="${esc(row.invoice_url)}" target="_blank" class="fw-bold text-primary text-decoration-none">${esc(row.invoice_no)}</a></td>
                            <td>${esc(row.date)}</td>
                            <td>${esc(row.vendor_name)}</td>
                            <td class="text-end">${fmt(row.exclusive_gst)}</td>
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
                    <td class="text-end">${fmt(p.exclusive_gst)}</td>
                    <td class="text-end">${fmt(p.total_gst)}</td>
                    <td class="text-end">${fmt(p.wht_amount)}</td>
                    <td class="text-end text-danger">${fmt(p.total_tax)}</td>
                </tr>
            `);

            // Sale Rows
            $('#saleCountBadge').text(s.count + ' Invoices');
            let sHtml = '';
            if (!res.sales.length) {
                sHtml = '<tr><td colspan="8" class="text-center text-muted py-4">No sale records found for selected filters.</td></tr>';
            } else {
                res.sales.forEach(row => {
                    sHtml += `
                        <tr>
                            <td><a href="${esc(row.invoice_url)}" target="_blank" class="fw-bold text-primary text-decoration-none">${esc(row.invoice_no)}</a></td>
                            <td>${esc(row.date)}</td>
                            <td>${esc(row.customer_name)}</td>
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
                    <td class="text-end">${fmt(s.sales_tax)}</td>
                    <td class="text-end">${fmt(s.mrp_tax)}</td>
                    <td class="text-end">${fmt(s.further_tax)}</td>
                    <td class="text-end">${fmt(s.adv_tax)}</td>
                    <td class="text-end text-success">${fmt(s.total_tax)}</td>
                </tr>
            `);
        });
    }

    $('#taxFilterForm').on('submit', function(e) {
        e.preventDefault();
        loadTaxReport();
    });

    $('#btnExportTaxCsv').on('click', function() {
        if (!lastReportData) return;
        const lines = [];
        lines.push(['Type', 'Invoice No', 'Date', 'Party', 'Status', 'Taxable/Excl GST', 'GST / Sales Tax', 'MRP Tax', 'Further Tax 4%', 'Adv / WHT', 'Total Tax', 'Net Bill'].join(','));
        lastReportData.purchases.forEach(r => {
            lines.push(['Purchase', `"${r.invoice_no}"`, `"${r.date}"`, `"${r.vendor_name}"`, `"${r.status}"`, r.exclusive_gst, r.total_gst, 0, 0, r.wht_amount, r.total_tax, r.net_amount].join(','));
        });
        lastReportData.sales.forEach(r => {
            lines.push(['Sale', `"${r.invoice_no}"`, `"${r.date}"`, `"${r.customer_name}"`, `"${r.status}"`, r.gross_amount, r.sales_tax, r.mrp_tax, r.further_tax, r.adv_tax, r.total_tax, r.net_amount].join(','));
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
