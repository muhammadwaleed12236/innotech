@extends('admin_panel.layout.app')

@section('content')
<style>
    .audit-page {
        padding: 12px 16px 30px;
        background: #f1f5f9;
        min-height: calc(100vh - 70px);
    }
    .kpi-card {
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 10px 12px;
        height: 100%;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
    }
    .kpi-lbl {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .3px;
        color: #64748b;
        margin-bottom: 3px;
    }
    .kpi-val {
        font-size: 16px;
        font-weight: 800;
        font-family: monospace;
    }
    .audit-table-wrap {
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
    }
    .audit-table thead th {
        background: #1e293b;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 9px 8px;
        white-space: nowrap;
        border-color: #334155;
    }
    .audit-table tbody td {
        font-size: 12px;
        padding: 7px 8px;
        vertical-align: middle;
    }
    @media print {
        .no-print, header, .sidebar, .navbar, footer { display: none !important; }
        .audit-page { padding: 0; background: #fff; }
    }
</style>

<div class="audit-page">
    {{-- Header & Filters --}}
    <div class="card border-0 shadow-sm mb-3 no-print" style="border-radius: 10px;">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-scale-balanced text-primary me-2"></i>Stock &amp; Discount Valuation Audit
                    </h5>
                    <small class="text-muted">Gross TP &minus; Own Margin + Purchase Tax + Adv Tax (0.1%) = <strong>Stock (Asset)</strong> | Other Discounts = <strong>Liabilities</strong></small>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <input type="date" id="date_from" class="form-control form-control-sm" style="width: 140px;" title="From Date">
                    <input type="date" id="date_to" class="form-control form-control-sm" style="width: 140px;" title="To Date">
                    <select id="vendor_id" class="form-select form-select-sm" style="width: 180px;">
                        <option value="all">All Vendors</option>
                        @foreach($vendors as $v)
                            <option value="{{ $v->id }}">{{ $v->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="btnSearch" class="btn btn-primary btn-sm fw-bold px-3">
                        <i class="fas fa-search me-1"></i> Filter
                    </button>
                    <button type="button" id="btnReset" class="btn btn-light border btn-sm fw-bold">
                        Reset
                    </button>
                    <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm fw-bold">
                        <i class="fas fa-print me-1"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- 6 KPI Summary Cards --}}
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-2">
            <div class="kpi-card">
                <div class="kpi-lbl">1. Gross Trade Price (TP)</div>
                <div class="kpi-val text-dark" id="kpiGrossTp">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="kpi-card" style="background: #faf5ff; border-color: #e9d5ff;">
                <div class="kpi-lbl" style="color: #7e22ce;">2. (-) Own Margin</div>
                <div class="kpi-val" style="color: #6b21a8;" id="kpiOwnMargin">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="kpi-card">
                <div class="kpi-lbl">3. (+) Purchase + Adv Tax</div>
                <div class="kpi-val text-info" id="kpiTaxes">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="kpi-card" style="background: #f0f9ff; border-color: #7dd3fc;">
                <div class="kpi-lbl text-primary">4. Stock Value (Asset)</div>
                <div class="kpi-val text-primary" id="kpiStockAsset">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="kpi-card" style="background: #fef2f2; border-color: #fca5a5;">
                <div class="kpi-lbl text-danger">5. Other Disc (Liabilities)</div>
                <div class="kpi-val text-danger" id="kpiOtherLiab">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="kpi-card" style="background: #f8fafc;">
                <div class="kpi-lbl">6. Vendor Net Payable</div>
                <div class="kpi-val text-dark" id="kpiNetPayable">Rs 0.00</div>
            </div>
        </div>
    </div>

    {{-- Detailed Audit Table --}}
    <div class="audit-table-wrap">
        <div class="table-responsive">
            <table class="table table-sm table-hover table-bordered mb-0 audit-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Invoice #</th>
                        <th>Date</th>
                        <th>Vendor</th>
                        <th>Item</th>
                        <th class="text-end">Qty (Pcs)</th>
                        <th class="text-end">Gross TP</th>
                        <th class="text-end" style="color:#d8b4fe;">(-) Own Margin</th>
                        <th class="text-end">(+) Purchase Tax</th>
                        <th class="text-end">(+) Adv Tax (0.1%)</th>
                        <th class="text-end" style="background:#0369a1;">Stock Value (Asset)</th>
                        <th class="text-end" style="background:#991b1b;">Other Disc (Liability)</th>
                        <th class="text-end">Net Payable</th>
                    </tr>
                </thead>
                <tbody id="auditBody">
                    <tr><td colspan="13" class="text-center py-4 text-muted">Loading...</td></tr>
                </tbody>
                <tfoot id="auditFoot" class="table-light fw-bold"></tfoot>
            </table>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
$(document).ready(function() {
    function fmt(n) {
        let v = parseFloat(n || 0);
        return 'Rs ' + v.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function loadAudit() {
        $('#auditBody').html('<tr><td colspan="13" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Loading...</td></tr>');
        $.get("{{ route('report.stock_valuation_audit.fetch') }}", {
            date_from: $('#date_from').val(),
            date_to: $('#date_to').val(),
            vendor_id: $('#vendor_id').val()
        }, function(res) {
            let t = res.totals || {};
            $('#kpiGrossTp').text(fmt(t.gross_tp));
            $('#kpiOwnMargin').text(fmt(t.own_margin));
            $('#kpiTaxes').text(fmt((parseFloat(t.purchase_tax || 0) + parseFloat(t.adv_tax || 0))));
            $('#kpiStockAsset').text(fmt(t.stock_value_asset));
            $('#kpiOtherLiab').text(fmt(t.other_disc_liability));
            $('#kpiNetPayable').text(fmt(t.net_payable));

            let rows = res.rows || [];
            if (rows.length === 0) {
                $('#auditBody').html('<tr><td colspan="13" class="text-center py-4 text-muted">No purchase items found.</td></tr>');
                $('#auditFoot').empty();
                return;
            }

            let html = '';
            rows.forEach((r, idx) => {
                let invUrl = `{{ url('/purchase') }}/${r.purchase_id}/invoice`;
                let liabTitle = `Customer: ${fmt(r.customer_disc)} | Return/Claims: ${fmt(r.return_claims)}` + (r.return_heads ? ` (${r.return_heads})` : '');
                html += `<tr>
                    <td class="text-muted">${idx + 1}</td>
                    <td class="font-monospace fw-bold"><a href="${invUrl}" target="_blank">${r.invoice_no}</a></td>
                    <td>${r.purchase_date}</td>
                    <td>${r.vendor_name}</td>
                    <td><div class="fw-semibold">${r.item_name}</div><small class="text-muted">${r.item_code}</small></td>
                    <td class="text-end font-monospace">${parseFloat(r.pieces).toLocaleString()}</td>
                    <td class="text-end font-monospace">${fmt(r.gross_tp)}</td>
                    <td class="text-end font-monospace fw-bold" style="color:#7e22ce;">${fmt(r.own_margin)}</td>
                    <td class="text-end font-monospace">${fmt(r.purchase_tax)}</td>
                    <td class="text-end font-monospace">${fmt(r.adv_tax)}</td>
                    <td class="text-end font-monospace fw-bold text-primary" style="background:#f0f9ff;">${fmt(r.stock_value_asset)}</td>
                    <td class="text-end font-monospace fw-bold text-danger" style="background:#fef2f2;" title="${liabTitle}">${fmt(r.other_disc_liability)}</td>
                    <td class="text-end font-monospace fw-bold">${fmt(r.net_payable)}</td>
                </tr>`;
            });
            $('#auditBody').html(html);

            $('#auditFoot').html(`<tr>
                <td colspan="6" class="text-end">TOTALS:</td>
                <td class="text-end font-monospace">${fmt(t.gross_tp)}</td>
                <td class="text-end font-monospace" style="color:#7e22ce;">${fmt(t.own_margin)}</td>
                <td class="text-end font-monospace">${fmt(t.purchase_tax)}</td>
                <td class="text-end font-monospace">${fmt(t.adv_tax)}</td>
                <td class="text-end font-monospace text-primary" style="background:#e0f2fe;">${fmt(t.stock_value_asset)}</td>
                <td class="text-end font-monospace text-danger" style="background:#fee2e2;">${fmt(t.other_disc_liability)}</td>
                <td class="text-end font-monospace">${fmt(t.net_payable)}</td>
            </tr>`);
        });
    }

    $('#btnSearch').click(loadAudit);
    $('#btnReset').click(function() {
        $('#date_from, #date_to').val('');
        $('#vendor_id').val('all');
        loadAudit();
    });

    loadAudit();
});
</script>
@endsection
