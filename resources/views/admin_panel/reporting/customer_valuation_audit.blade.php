@extends('admin_panel.layout.app')

@section('content')
<style>
    .audit-page { padding: 12px 16px 30px; background: #f1f5f9; min-height: calc(100vh - 70px); }
    .kpi-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 12px; height: 100%; }
    .kpi-lbl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 3px; }
    .kpi-val { font-size: 16px; font-weight: 800; font-family: monospace; }
    .audit-table-wrap { background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; }
    .audit-table { width: 100%; table-layout: fixed; }
    .audit-table thead th { background: #1e293b; color: #fff; font-size: 10px; font-weight: 700; text-transform: uppercase; padding: 7px 6px; white-space: normal; line-height: 1.2; vertical-align: middle; }
    .audit-table tbody td { font-size: 11.5px; padding: 6px 6px; vertical-align: middle; word-break: break-word; }
    .audit-table tfoot td { font-size: 11.5px; padding: 6px 6px; word-break: break-word; }
    @media print { .no-print, header, .sidebar, .navbar, footer { display: none !important; } .audit-page { padding: 0; background: #fff; } }
</style>

<div class="audit-page">
    <div class="card border-0 shadow-sm mb-3 no-print" style="border-radius: 10px;">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-users text-success me-2"></i>Customer Sales &amp; Discount Audit
                    </h5>
                    <small class="text-muted">Gross Sale &minus; Customer Discount Passed + Taxes = <strong>Net Sale Receivable</strong></small>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <input type="date" id="date_from" class="form-control form-control-sm" style="width: 140px;">
                    <input type="date" id="date_to" class="form-control form-control-sm" style="width: 140px;">
                    <select id="customer_id" class="form-select form-select-sm" style="width: 200px;">
                        <option value="all">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->customer_name }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="btnSearch" class="btn btn-primary btn-sm fw-bold px-3"><i class="fas fa-search me-1"></i> Filter</button>
                    <button type="button" id="btnReset" class="btn btn-light border btn-sm fw-bold">Reset</button>
                    <button type="button" id="btnExportExcel" class="btn btn-success btn-sm fw-bold"><i class="fas fa-file-excel me-1"></i> Excel</button>
                    <button type="button" onclick="window.print()" class="btn btn-danger btn-sm fw-bold"><i class="fas fa-file-pdf me-1"></i> PDF</button>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
            <div class="kpi-card">
                <div class="kpi-lbl">1. Total Qty Sold</div>
                <div class="kpi-val text-dark" id="kpiPieces">0 Pcs</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card">
                <div class="kpi-lbl">2. Gross Sale Value</div>
                <div class="kpi-val text-dark" id="kpiGrossSale">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card" style="background: #fffbeb; border-color: #fde68a;">
                <div class="kpi-lbl" style="color: #b45309;">3. (-) Customer Discount Passed</div>
                <div class="kpi-val" style="color: #b45309;" id="kpiCustDisc">Rs 0.00</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card" style="background: #f0fdf4; border-color: #86efac;">
                <div class="kpi-lbl text-success">4. Net Sale Receivable</div>
                <div class="kpi-val text-success" id="kpiNetSale">Rs 0.00</div>
            </div>
        </div>
    </div>

    <div class="audit-table-wrap">
        <div class="table-responsive">
            <table class="table table-sm table-hover table-bordered mb-0 audit-table">
                <thead>
                    <tr>
                        <th style="width: 3%;">#</th>
                        <th style="width: 9%;">Invoice #</th>
                        <th style="width: 8%;">Date</th>
                        <th style="width: 14%;">Customer</th>
                        <th style="width: 24%;">Item</th>
                        <th class="text-end" style="width: 8%;">Qty (Pcs)</th>
                        <th class="text-end" style="width: 9%;">Gross Sale</th>
                        <th class="text-end" style="width: 8%; color:#fde68a;">(-) Cust. Disc</th>
                        <th class="text-end" style="width: 8%;">(+) Tax</th>
                        <th class="text-end" style="width: 9%; background:#15803d;">Net Sale</th>
                    </tr>
                </thead>
                <tbody id="custBody">
                    <tr><td colspan="10" class="text-center py-4 text-muted">Loading...</td></tr>
                </tbody>
                <tfoot id="custFoot" class="table-light fw-bold"></tfoot>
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

    function loadCustomerAudit() {
        $('#custBody').html('<tr><td colspan="10" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Loading...</td></tr>');
        $.get("{{ route('report.customer_valuation_audit.fetch') }}", {
            date_from: $('#date_from').val(),
            date_to: $('#date_to').val(),
            customer_id: $('#customer_id').val()
        }, function(res) {
            let t = res.totals || {};
            $('#kpiPieces').text(parseFloat(t.pieces || 0).toLocaleString() + ' Pcs');
            $('#kpiGrossSale').text(fmt(t.gross_sale));
            $('#kpiCustDisc').text(fmt(t.customer_disc));
            $('#kpiNetSale').text(fmt(t.net_sale));

            let rows = res.rows || [];
            window._custRows = rows;
            if (rows.length === 0) {
                $('#custBody').html('<tr><td colspan="10" class="text-center py-4 text-muted">No sales found.</td></tr>');
                $('#custFoot').empty();
                return;
            }

            let html = '';
            rows.forEach((r, idx) => {
                let invUrl = `{{ url('/sales') }}/${r.sale_id}/invoice`;
                html += `<tr>
                    <td class="text-muted">${idx + 1}</td>
                    <td class="font-monospace fw-bold"><a href="${invUrl}" target="_blank">${r.invoice_no}</a></td>
                    <td>${r.sale_date}</td>
                    <td>${r.customer_name}</td>
                    <td><div class="fw-semibold">${r.item_name}</div><small class="text-muted">${r.item_code}</small></td>
                    <td class="text-end font-monospace fw-bold">${parseFloat(r.pieces).toLocaleString()} Pcs</td>
                    <td class="text-end font-monospace">${fmt(r.gross_sale)}</td>
                    <td class="text-end font-monospace fw-bold" style="color:#b45309;">${fmt(r.customer_disc)}</td>
                    <td class="text-end font-monospace">${fmt(r.tax_amount)}</td>
                    <td class="text-end font-monospace fw-bold text-success" style="background:#f0fdf4;">${fmt(r.net_sale)}</td>
                </tr>`;
            });
            $('#custBody').html(html);

            $('#custFoot').html(`<tr>
                <td colspan="5" class="text-end">TOTALS:</td>
                <td class="text-end font-monospace">${parseFloat(t.pieces || 0).toLocaleString()} Pcs</td>
                <td class="text-end font-monospace">${fmt(t.gross_sale)}</td>
                <td class="text-end font-monospace" style="color:#b45309;">${fmt(t.customer_disc)}</td>
                <td class="text-end font-monospace">${fmt(t.tax_amount)}</td>
                <td class="text-end font-monospace text-success" style="background:#dcfce7;">${fmt(t.net_sale)}</td>
            </tr>`);
        });
    }

    $('#btnSearch').click(loadCustomerAudit);
    $('#btnReset').click(function() {
        $('#date_from, #date_to').val('');
        $('#customer_id').val('all');
        $('#btnExportExcel').click(function() {
        let rows = window._custRows || [];
        if (!rows.length) { alert('No data to export'); return; }
        let csv = ['Invoice #,Date,Customer,Item,Qty (Pcs),Gross Sale,Customer Disc,Tax,Net Sale'];
        rows.forEach(r => {
            csv.push([
                `"${r.invoice_no}"`, `"${r.sale_date}"`, `"${(r.customer_name||'').replace(/"/g,'""')}"`,
                `"${(r.item_name||'').replace(/"/g,'""')}"`, r.pieces, r.gross_sale, r.customer_disc, r.tax_amount, r.net_sale
            ].join(','));
        });
        let blob = new Blob(['\uFEFF' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        let a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'customer_sales_audit_' + new Date().toISOString().slice(0,10) + '.csv';
        a.click();
    });

    loadCustomerAudit();
    });

    $('#btnExportExcel').click(function() {
        let rows = window._custRows || [];
        if (!rows.length) { alert('No data to export'); return; }
        let csv = ['Invoice #,Date,Customer,Item,Qty (Pcs),Gross Sale,Customer Disc,Tax,Net Sale'];
        rows.forEach(r => {
            csv.push([
                `"${r.invoice_no}"`, `"${r.sale_date}"`, `"${(r.customer_name||'').replace(/"/g,'""')}"`,
                `"${(r.item_name||'').replace(/"/g,'""')}"`, r.pieces, r.gross_sale, r.customer_disc, r.tax_amount, r.net_sale
            ].join(','));
        });
        let blob = new Blob(['\uFEFF' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        let a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'customer_sales_audit_' + new Date().toISOString().slice(0,10) + '.csv';
        a.click();
    });

    loadCustomerAudit();
});
</script>
@endsection
