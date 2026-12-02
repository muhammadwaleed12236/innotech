@extends('admin_panel.layout.app')

@section('content')
<style>
    .itdc-page {
        padding: 12px 14px 36px;
        background: #f1f5f9;
        min-height: calc(100vh - 70px);
    }
    .itdc-filter-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
        padding: 12px 14px;
        margin-bottom: 12px;
    }
    .itdc-sheet {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 16px 18px 24px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, .05);
    }
    .itdc-company-name {
        text-align: center;
        color: #1d4ed8;
        font-size: 20px;
        font-weight: 800;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        margin: 0;
    }
    .itdc-report-subtitle {
        text-align: center;
        color: #0f766e;
        font-size: 14px;
        font-weight: 700;
        margin: 2px 0 10px;
    }
    .itdc-meta-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 11.5px;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 8px;
        flex-wrap: wrap;
        gap: 8px;
    }
    .itdc-table-wrap {
        width: 100%;
        overflow-x: auto;
    }
    table.itdc-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5px;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    table.itdc-table th,
    table.itdc-table td {
        border: 1px solid #334155;
        padding: 3px 5px;
        vertical-align: middle;
    }
    table.itdc-table thead th {
        background: #f1f5f9;
        color: #0f172a;
        font-weight: 800;
        text-align: center;
        white-space: nowrap;
        border-bottom: 1.5px solid #0f172a;
    }
    table.itdc-table thead tr.itdc-hdr-top th {
        background: #e2e8f0;
        font-size: 11px;
        letter-spacing: 0.3px;
    }
    .itdc-num {
        text-align: right;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        white-space: nowrap;
    }
    .itdc-center {
        text-align: center;
        white-space: nowrap;
    }
    .itdc-group-hdr td {
        border: none !important;
        border-bottom: 1.5px solid #0f172a !important;
        padding: 9px 4px 3px !important;
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        color: #000000;
        background: #ffffff !important;
    }
    .itdc-group-total td {
        border: none !important;
        border-top: 1px solid #0f172a !important;
        border-bottom: 2px solid #0f172a !important;
        background: #f8fafc !important;
        font-weight: 800;
        font-size: 10.5px;
        padding: 4px 5px !important;
    }
    .itdc-sale-col { background-color: #ffffff; }
    .itdc-pur-col { background-color: #fcfdfe; }
    .itdc-group-total td.itdc-sale-col,
    .itdc-group-total td.itdc-pur-col {
        background-color: #f8fafc !important;
    }
    .itdc-summary-wrap {
        margin-top: 14px;
        border-top: 1.5px dashed #64748b;
        padding-top: 10px;
        display: flex;
        justify-content: center;
    }
    table.itdc-summary-table {
        width: 100%;
        max-width: 720px;
        border-collapse: collapse;
        font-size: 11.5px;
        font-variant-numeric: tabular-nums;
    }
    table.itdc-summary-table th {
        background: #94a3b8;
        color: #000000;
        font-weight: 800;
        text-align: center;
        padding: 4px 10px;
        border: 1px solid #475569;
        font-size: 11px;
    }
    table.itdc-summary-table td {
        padding: 3.5px 10px;
        color: #0f172a;
    }
    table.itdc-summary-table td.lbl {
        text-align: right;
        font-weight: 700;
        width: 38%;
        padding-right: 12px;
    }
    table.itdc-summary-table td.val {
        text-align: right;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 700;
        width: 20.6%;
    }
    table.itdc-summary-table tr.diff-sep td.val-diff {
        border-top: 1px solid #0f172a;
    }
    table.itdc-summary-table tr.itdc-dashed-row td {
        border-bottom: 1.5px dashed #64748b;
        padding-bottom: 6px;
    }
    table.itdc-summary-table tr.itdc-last-row td {
        padding-top: 6px;
        border-bottom: 1.5px dashed #64748b;
        padding-bottom: 6px;
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 6mm;
        }
        .no-print, header, .sidebar, .navbar, .horizontal-menu, footer {
            display: none !important;
        }
        body, .main-wrapper, .page-wrapper, .content-wrapper, .itdc-page {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .itdc-sheet {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
        .itdc-table-wrap {
            overflow: visible !important;
        }
        table.itdc-table {
            font-size: 8.5px !important;
        }
        table.itdc-table th,
        table.itdc-table td {
            padding: 2px 3px !important;
            border-color: #000 !important;
        }
        table.itdc-table thead {
            display: table-header-group;
        }
        table.itdc-table tr {
            page-break-inside: avoid;
        }
        .itdc-summary-wrap {
            page-break-inside: avoid;
        }
    }
</style>

<div class="itdc-page">
    {{-- Filter Toolbar --}}
    <div class="itdc-filter-card no-print">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
            <div>
                <h5 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-file-invoice-dollar text-primary me-2"></i>Purchase / Sale Discounts &amp; Tax Comparison (Item Wise)
                </h5>
                <small class="text-muted">3rd Schedule, Exempt, Reduced Rate &amp; Non-3rd Schedule discounts and tax reconciliation</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnPresetToday">Today</button>
                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnPresetMonth">This Month</button>
                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnPresetAll">All Time</button>
                <button type="button" class="btn btn-success btn-sm fw-bold" id="btnExportExcel">
                    <i class="fas fa-file-excel me-1"></i> Excel
                </button>
                <button type="button" class="btn btn-danger btn-sm fw-bold" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Print / PDF
                </button>
            </div>
        </div>

        <form id="itdcFilterForm" class="row g-2 align-items-end">
            <div class="col-md-2 col-6">
                <label class="form-label mb-1 fw-bold small text-secondary">From Date</label>
                <input type="date" id="date_from" name="date_from" class="form-control form-control-sm" value="{{ date('Y-m-01') }}">
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label mb-1 fw-bold small text-secondary">To Date</label>
                <input type="date" id="date_to" name="date_to" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
            </div>
            @if(auth()->user()->isSuperAdmin())
            <div class="col-md-2 col-6">
                <label class="form-label mb-1 fw-bold small text-secondary">Branch</label>
                <select id="branch_id" name="branch_id" class="form-select form-select-sm">
                    <option value="all">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-2 col-6">
                <label class="form-label mb-1 fw-bold small text-secondary">Category</label>
                <select id="category_id" name="category_id" class="form-select form-select-sm">
                    <option value="all">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label mb-1 fw-bold small text-secondary">Tax Schedule</label>
                <select id="tax_group" name="tax_group" class="form-select form-select-sm">
                    <option value="all">All Tax Groups</option>
                    <option value="3RD SCHEDULE">3RD SCHEDULE</option>
                    <option value="EXEMPT">EXEMPT</option>
                    <option value="GOOD AT REDUCED RATE">GOOD AT REDUCED RATE</option>
                    <option value="NON THIRD SCHEDULE">NON THIRD SCHEDULE</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="form-label mb-1 fw-bold small text-secondary">Group Style</label>
                <select id="group_mode" name="group_mode" class="form-select form-select-sm">
                    <option value="tax_schedule">Tax Schedule Only</option>
                    <option value="tax_and_category">Tax Schedule + Category</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="form-label mb-1 fw-bold small text-secondary">Purchase Basis</label>
                <select id="comparison_mode" name="comparison_mode" class="form-select form-select-sm">
                    <option value="matched_sold_qty">Matched to Sold Qty (Batch Avg)</option>
                    <option value="period_totals">Actual Period Purchases vs Sales</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="form-label mb-1 fw-bold small text-secondary">Search Item / Batch</label>
                <input type="text" id="search" name="search" class="form-control form-control-sm" placeholder="Code, Title or Batch No...">
            </div>
            <div class="col-md-2 col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm fw-bold flex-fill" id="btnFetchReport">
                    <i class="fas fa-search me-1"></i> Generate
                </button>
                <button type="button" class="btn btn-light border btn-sm fw-bold" id="btnResetFilters">Reset</button>
            </div>
        </form>
    </div>

    {{-- Printable Sheet --}}
    <div class="itdc-sheet">
        <h2 class="itdc-company-name" id="rptCompanyName">{{ \App\Models\Setting::get('company_name', config('app.name', 'MS SALEEM & CO')) }}</h2>
        <div class="itdc-report-subtitle" id="rptTitleRange">
            Purchase / Sale Discounts &amp; Tax Comparison Item Wise
        </div>

        <div class="itdc-meta-bar">
            <div>Print Date &amp; Time : <span id="rptPrintTime">{{ now()->format('d/m/Y h:i:sa') }}</span></div>
            <div>Mode : <span id="rptModeLabel">Matched to Sold Qty</span> &nbsp;|&nbsp; Items : <span id="rptItemCount">0</span></div>
        </div>

        <div class="itdc-table-wrap">
            <table class="itdc-table" id="itdcReportTable">
                <thead>
                    <tr class="itdc-hdr-top">
                        <th rowspan="2" style="width: 32px;">S.<br>No</th>
                        <th rowspan="2" style="width: 56px;">Item<br>ID</th>
                        <th rowspan="2" style="min-width: 190px; text-align:left; padding-left:6px;">Item Title</th>
                        <th rowspan="2" style="width: 82px;">Batch No.</th>
                        <th colspan="9">SALE</th>
                        <th colspan="7">PURCHASES</th>
                    </tr>
                    <tr>
                        <th>Qty</th>
                        <th>S. Amount</th>
                        <th>R. Disc</th>
                        <th>S. Disc</th>
                        <th>S. Tax</th>
                        <th>MRP</th>
                        <th>URC</th>
                        <th>Exc.</th>
                        <th>Adv.</th>
                        <th>R. Disc</th>
                        <th>S. Disc</th>
                        <th>S. Tax</th>
                        <th>MRP</th>
                        <th>URC</th>
                        <th>Exc.</th>
                        <th>Adv.</th>
                    </tr>
                </thead>
                <tbody id="itdcTableBody">
                    <tr>
                        <td colspan="20" class="text-center py-4 text-muted">
                            <span class="spinner-border spinner-border-sm me-2"></span>Loading comparison report...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Page 3 Summary Reconciliation --}}
        <div class="itdc-summary-wrap" id="itdcSummaryContainer" style="display:none;">
            <table class="itdc-summary-table">
                <thead>
                    <tr>
                        <th style="background:transparent; border:none;"></th>
                        <th>SALE</th>
                        <th>PURCHASES</th>
                        <th>DIFFERENCE</th>
                    </tr>
                </thead>
                <tbody id="itdcSummaryBody"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
$(document).ready(function() {
    let lastReportData = null;

    function fmtNum(val, decimals = 2) {
        const n = parseFloat(val || 0);
        return n.toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function fmtQty(val) {
        const n = parseFloat(val || 0);
        return Number.isInteger(n)
            ? n.toLocaleString('en-US')
            : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fetchReport() {
        const $btn = $('#btnFetchReport');
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading');

        $.get("{{ route('report.item_tax_discount_comparison.fetch') }}", $('#itdcFilterForm').serialize())
            .done(function(res) {
                lastReportData = res;
                renderReport(res);
            })
            .fail(function() {
                $('#itdcTableBody').html('<tr><td colspan="20" class="text-center text-danger py-4 fw-bold">Failed to load report data. Please try again.</td></tr>');
                $('#itdcSummaryContainer').hide();
            })
            .always(function() {
                $btn.prop('disabled', false).html(origHtml);
            });
    }

    function renderReport(res) {
        const meta = res.meta || {};
        const groups = res.groups || [];
        const s = res.summary || {};

        $('#rptCompanyName').text(meta.company_name || 'MS SALEEM & CO');
        $('#rptTitleRange').text(`Purchase / Sale Discounts & Tax Comparison Item Wise From Date ${meta.date_from || 'All'} To ${meta.date_to || 'All'}`);
        $('#rptPrintTime').text(meta.printed_at || '');
        $('#rptItemCount').text(meta.total_items || 0);
        $('#rptModeLabel').text(meta.comparison_mode === 'period_totals' ? 'Actual Period Purchases vs Sales' : 'Matched to Sold Qty (Batch Avg)');

        if (!groups.length) {
            $('#itdcTableBody').html('<tr><td colspan="20" class="text-center py-4 text-muted fw-semibold">No matching sale/purchase records found for the selected filters.</td></tr>');
            $('#itdcSummaryContainer').hide();
            return;
        }

        let html = '';
        groups.forEach(function(grp) {
            html += `<tr class="itdc-group-hdr"><td colspan="20">${escapeHtml(grp.group_name)}</td></tr>`;

            (grp.rows || []).forEach(function(r) {
                html += `
                    <tr>
                        <td class="itdc-center">${r.s_no}</td>
                        <td class="itdc-center font-monospace">${escapeHtml(r.item_id)}</td>
                        <td style="font-weight: 500;">${escapeHtml(r.item_title)}</td>
                        <td class="itdc-center font-monospace">${escapeHtml(r.batch_no)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtQty(r.sale_qty)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtNum(r.sale_amount)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtNum(r.sale_r_disc)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtNum(r.sale_s_disc)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtNum(r.sale_s_tax)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtNum(r.sale_mrp)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtNum(r.sale_urc)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtNum(r.sale_exc)}</td>
                        <td class="itdc-num itdc-sale-col">${fmtNum(r.sale_adv)}</td>
                        <td class="itdc-num itdc-pur-col">${fmtNum(r.pur_r_disc)}</td>
                        <td class="itdc-num itdc-pur-col">${fmtNum(r.pur_s_disc)}</td>
                        <td class="itdc-num itdc-pur-col">${fmtNum(r.pur_s_tax)}</td>
                        <td class="itdc-num itdc-pur-col">${fmtNum(r.pur_mrp)}</td>
                        <td class="itdc-num itdc-pur-col">${fmtNum(r.pur_urc)}</td>
                        <td class="itdc-num itdc-pur-col">${fmtNum(r.pur_exc)}</td>
                        <td class="itdc-num itdc-pur-col">${fmtNum(r.pur_adv)}</td>
                    </tr>
                `;
            });

            const gt = grp.totals || {};
            html += `
                <tr class="itdc-group-total">
                    <td colspan="4" style="text-align: right; padding-right: 12px !important;">Group Total :</td>
                    <td class="itdc-num itdc-sale-col">${fmtQty(gt.sale_qty)}</td>
                    <td class="itdc-num itdc-sale-col">${fmtNum(gt.sale_amount)}</td>
                    <td class="itdc-num itdc-sale-col">${fmtNum(gt.sale_r_disc)}</td>
                    <td class="itdc-num itdc-sale-col">${fmtNum(gt.sale_s_disc)}</td>
                    <td class="itdc-num itdc-sale-col">${fmtNum(gt.sale_s_tax)}</td>
                    <td class="itdc-num itdc-sale-col">${fmtNum(gt.sale_mrp)}</td>
                    <td class="itdc-num itdc-sale-col">${fmtNum(gt.sale_urc)}</td>
                    <td class="itdc-num itdc-sale-col">${fmtNum(gt.sale_exc)}</td>
                    <td class="itdc-num itdc-sale-col">${fmtNum(gt.sale_adv)}</td>
                    <td class="itdc-num itdc-pur-col">${fmtNum(gt.pur_r_disc)}</td>
                    <td class="itdc-num itdc-pur-col">${fmtNum(gt.pur_s_disc)}</td>
                    <td class="itdc-num itdc-pur-col">${fmtNum(gt.pur_s_tax)}</td>
                    <td class="itdc-num itdc-pur-col">${fmtNum(gt.pur_mrp)}</td>
                    <td class="itdc-num itdc-pur-col">${fmtNum(gt.pur_urc)}</td>
                    <td class="itdc-num itdc-pur-col">${fmtNum(gt.pur_exc)}</td>
                    <td class="itdc-num itdc-pur-col">${fmtNum(gt.pur_adv)}</td>
                </tr>
            `;
        });

        $('#itdcTableBody').html(html);

        // Summary Reconciliation Block (Exact Page 3 Pattern)
        const summaryHtml = `
            <tr><td class="lbl">Sale Qty. :</td><td class="val">${fmtNum(s.sale_qty)}</td><td class="val"></td><td class="val"></td></tr>
            <tr><td class="lbl">S. Amount :</td><td class="val">${fmtNum(s.sale_amount)}</td><td class="val"></td><td class="val"></td></tr>
            <tr><td class="lbl">Reg Disc. :</td><td class="val">${fmtNum(s.reg_disc?.sale)}</td><td class="val">${fmtNum(s.reg_disc?.purchase)}</td><td class="val">${fmtNum(s.reg_disc?.diff)}</td></tr>
            <tr><td class="lbl">Spl. Disc. :</td><td class="val">${fmtNum(s.spl_disc?.sale)}</td><td class="val">${fmtNum(s.spl_disc?.purchase)}</td><td class="val val-diff">${fmtNum(s.spl_disc?.diff)}</td></tr>
            <tr class="diff-sep"><td class="lbl">Reg. + Spl. Disc. (Only Sale Ret.) :</td><td class="val">${fmtNum(s.sale_ret_disc?.sale)}</td><td class="val"></td><td class="val val-diff">${fmtNum(s.sale_ret_disc?.diff)}</td></tr>
            <tr><td class="lbl">GST Tax :</td><td class="val">${fmtNum(s.gst_tax?.sale)}</td><td class="val">${fmtNum(s.gst_tax?.purchase)}</td><td class="val">${fmtNum(s.gst_tax?.diff)}</td></tr>
            <tr><td class="lbl">MRP :</td><td class="val">${fmtNum(s.mrp?.sale)}</td><td class="val">${fmtNum(s.mrp?.purchase)}</td><td class="val val-diff">${fmtNum(s.mrp?.diff)}</td></tr>
            <tr><td class="lbl">URC :</td><td class="val">${fmtNum(s.urc?.sale)}</td><td class="val">${fmtNum(s.urc?.purchase)}</td><td class="val val-diff">${fmtNum(s.urc?.diff)}</td></tr>
            <tr><td class="lbl">Exc. Duty :</td><td class="val">${fmtNum(s.exc_duty?.sale)}</td><td class="val">${fmtNum(s.exc_duty?.purchase)}</td><td class="val val-diff">${fmtNum(s.exc_duty?.diff)}</td></tr>
            <tr><td class="lbl">Adv. Tax :</td><td class="val">${fmtNum(s.adv_tax?.sale)}</td><td class="val">${fmtNum(s.adv_tax?.purchase)}</td><td class="val val-diff">${fmtNum(s.adv_tax?.diff)}</td></tr>
            <tr class="itdc-dashed-row"><td class="lbl">Misc. Sale Activities :</td><td class="val">${fmtNum(s.misc_activities?.sale)}</td><td class="val"></td><td class="val val-diff">${fmtNum(s.misc_activities?.diff)}</td></tr>
            <tr class="itdc-last-row"><td class="lbl">Total Expenses :</td><td class="val">${fmtNum(s.total_expenses?.sale)}</td><td class="val"></td><td class="val val-diff">${fmtNum(s.total_expenses?.diff)}</td></tr>
        `;
        $('#itdcSummaryBody').html(summaryHtml);
        $('#itdcSummaryContainer').show();
    }

    $('#itdcFilterForm').on('submit', function(e) {
        e.preventDefault();
        fetchReport();
    });

    $('#btnPresetToday').on('click', function() {
        const d = new Date().toISOString().slice(0, 10);
        $('#date_from').val(d);
        $('#date_to').val(d);
        fetchReport();
    });

    $('#btnPresetMonth').on('click', function() {
        const now = new Date();
        const first = new Date(now.getFullYear(), now.getMonth(), 1).toISOString().slice(0, 10);
        const today = now.toISOString().slice(0, 10);
        $('#date_from').val(first);
        $('#date_to').val(today);
        fetchReport();
    });

    $('#btnPresetAll').on('click', function() {
        $('#date_from, #date_to').val('');
        fetchReport();
    });

    $('#btnResetFilters').on('click', function() {
        $('#itdcFilterForm')[0].reset();
        const now = new Date();
        $('#date_from').val(new Date(now.getFullYear(), now.getMonth(), 1).toISOString().slice(0, 10));
        $('#date_to').val(now.toISOString().slice(0, 10));
        fetchReport();
    });

    $('#btnExportExcel').on('click', function() {
        if (!lastReportData || !(lastReportData.groups || []).length) {
            alert('No data available to export.');
            return;
        }
        const csvEsc = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        const lines = [];
        lines.push([
            'Tax Group', 'S.No', 'Item ID', 'Item Title', 'Batch No',
            'Sale Qty', 'Sale Amount', 'Sale R.Disc', 'Sale S.Disc', 'Sale S.Tax', 'Sale MRP', 'Sale URC', 'Sale Exc', 'Sale Adv',
            'Pur R.Disc', 'Pur S.Disc', 'Pur S.Tax', 'Pur MRP', 'Pur URC', 'Pur Exc', 'Pur Adv'
        ].map(csvEsc).join(','));

        (lastReportData.groups || []).forEach(function(grp) {
            (grp.rows || []).forEach(function(r) {
                lines.push([
                    grp.group_name, r.s_no, r.item_id, r.item_title, r.batch_no,
                    r.sale_qty, r.sale_amount, r.sale_r_disc, r.sale_s_disc, r.sale_s_tax, r.sale_mrp, r.sale_urc, r.sale_exc, r.sale_adv,
                    r.pur_r_disc, r.pur_s_disc, r.pur_s_tax, r.pur_mrp, r.pur_urc, r.pur_exc, r.pur_adv
                ].map(csvEsc).join(','));
            });
            const gt = grp.totals || {};
            lines.push([
                grp.group_name, '', '', 'Group Total', '',
                gt.sale_qty, gt.sale_amount, gt.sale_r_disc, gt.sale_s_disc, gt.sale_s_tax, gt.sale_mrp, gt.sale_urc, gt.sale_exc, gt.sale_adv,
                gt.pur_r_disc, gt.pur_s_disc, gt.pur_s_tax, gt.pur_mrp, gt.pur_urc, gt.pur_exc, gt.pur_adv
            ].map(csvEsc).join(','));
        });

        const s = lastReportData.summary || {};
        lines.push('');
        lines.push(['SUMMARY RECONCILIATION', 'SALE', 'PURCHASES', 'DIFFERENCE'].map(csvEsc).join(','));
        lines.push(['Sale Qty.', s.sale_qty, '', ''].map(csvEsc).join(','));
        lines.push(['S. Amount', s.sale_amount, '', ''].map(csvEsc).join(','));
        lines.push(['Reg Disc.', s.reg_disc?.sale, s.reg_disc?.purchase, s.reg_disc?.diff].map(csvEsc).join(','));
        lines.push(['Spl. Disc.', s.spl_disc?.sale, s.spl_disc?.purchase, s.spl_disc?.diff].map(csvEsc).join(','));
        lines.push(['Reg. + Spl. Disc. (Only Sale Ret.)', s.sale_ret_disc?.sale, '', s.sale_ret_disc?.diff].map(csvEsc).join(','));
        lines.push(['GST Tax', s.gst_tax?.sale, s.gst_tax?.purchase, s.gst_tax?.diff].map(csvEsc).join(','));
        lines.push(['MRP', s.mrp?.sale, s.mrp?.purchase, s.mrp?.diff].map(csvEsc).join(','));
        lines.push(['URC', s.urc?.sale, s.urc?.purchase, s.urc?.diff].map(csvEsc).join(','));
        lines.push(['Exc. Duty', s.exc_duty?.sale, s.exc_duty?.purchase, s.exc_duty?.diff].map(csvEsc).join(','));
        lines.push(['Adv. Tax', s.adv_tax?.sale, s.adv_tax?.purchase, s.adv_tax?.diff].map(csvEsc).join(','));
        lines.push(['Misc. Sale Activities', s.misc_activities?.sale, '', s.misc_activities?.diff].map(csvEsc).join(','));
        lines.push(['Total Expenses', s.total_expenses?.sale, '', s.total_expenses?.diff].map(csvEsc).join(','));

        const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'purchase_sale_tax_discount_comparison_' + new Date().toISOString().slice(0, 10) + '.csv';
        a.click();
    });

    fetchReport();
});
</script>
@endsection
