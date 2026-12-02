@extends('admin_panel.layout.app')

@section('content')
<style>
    .cmp-page { padding: 12px 16px 30px; background: #f1f5f9; min-height: calc(100vh - 70px); }
    .cmp-card { background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(15, 23, 42, .05); height: 100%; }
    .cmp-hdr { padding: 10px 16px; color: #fff; font-weight: 700; display: flex; justify-content: space-between; align-items: center; }
    .cmp-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 16px; border-bottom: 1px dashed #e2e8f0; font-size: 13px; }
    .cmp-row:last-child { border-bottom: none; }
    @media print { .no-print, header, .sidebar, .navbar, footer { display: none !important; } .cmp-page { padding: 0; background: #fff; } }
</style>

<div class="cmp-page">
    <div class="card border-0 shadow-sm mb-3 no-print" style="border-radius: 10px;">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-code-compare text-primary me-2"></i>Sale vs Purchase Complete Comparison
                    </h5>
                    <small class="text-muted">Side-by-side comparison of Purchase Stock (Assets), Customer &amp; Return Liabilities, and Sales</small>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <input type="date" id="date_from" class="form-control form-control-sm" style="width: 140px;">
                    <input type="date" id="date_to" class="form-control form-control-sm" style="width: 140px;">
                    <button type="button" id="btnSearch" class="btn btn-primary btn-sm fw-bold px-3"><i class="fas fa-search me-1"></i> Compare</button>
                    <button type="button" id="btnReset" class="btn btn-light border btn-sm fw-bold">Reset</button>
                    <button type="button" id="btnExportExcel" class="btn btn-success btn-sm fw-bold"><i class="fas fa-file-excel me-1"></i> Excel</button>
                    <button type="button" onclick="window.print()" class="btn btn-danger btn-sm fw-bold"><i class="fas fa-file-pdf me-1"></i> PDF</button>
                    <a href="{{ route('report.item_tax_discount_comparison') }}" class="btn btn-outline-primary btn-sm fw-bold"><i class="fas fa-table-list me-1"></i> Item-Wise Tax &amp; Disc Report</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        {{-- Purchase Side --}}
        <div class="col-md-6">
            <div class="cmp-card">
                <div class="cmp-hdr" style="background: #1e293b; border-bottom: 3px solid #38bdf8;">
                    <span><i class="fas fa-cart-flatbed text-info me-2"></i>1. PURCHASE SIDE (STOCK &amp; LIABILITIES)</span>
                    <a href="{{ route('report.stock_valuation_audit') }}" target="_blank" class="btn btn-xs btn-outline-light" style="font-size: 11px;">View Audit</a>
                </div>
                <div>
                    <div class="cmp-row"><span>Gross Trade Price (TP)</span><strong class="font-monospace" id="pGrossTp">Rs 0.00</strong></div>
                    <div class="cmp-row"><span>(-) Own Margin (Dist Disc%)</span><strong class="font-monospace" style="color:#7e22ce;" id="pOwnMargin">Rs 0.00</strong></div>
                    <div class="cmp-row"><span>(+) Purchase Tax (GST / MRP / Red)</span><strong class="font-monospace" id="pTax">Rs 0.00</strong></div>
                    <div class="cmp-row"><span>(+) Adv Tax (0.1%)</span><strong class="font-monospace" id="pAdvTax">Rs 0.00</strong></div>
                    <div class="cmp-row" style="background: #f0f9ff;"><span class="fw-bold text-primary">Stock Value (Asset Side)</span><strong class="font-monospace text-primary fs-6" id="pStockAsset">Rs 0.00</strong></div>
                    <div class="cmp-row"><span>Customer Discount Pool (Liability)</span><strong class="font-monospace text-warning" id="pCustDisc">Rs 0.00</strong></div>
                    <div class="cmp-row"><span>Return / Claims Pool (Liability)</span><strong class="font-monospace text-danger" id="pRetClaims">Rs 0.00</strong></div>
                    <div class="cmp-row" style="background: #f8fafc;"><span class="fw-bold">Vendor Net Payable</span><strong class="font-monospace fs-6" id="pNetPayable">Rs 0.00</strong></div>
                </div>
            </div>
        </div>

        {{-- Sale Side --}}
        <div class="col-md-6">
            <div class="cmp-card">
                <div class="cmp-hdr" style="background: #14532d; border-bottom: 3px solid #4ade80;">
                    <span><i class="fas fa-cash-register text-success me-2"></i>2. SALE SIDE (CUSTOMER REVENUE)</span>
                    <a href="{{ route('report.customer_valuation_audit') }}" target="_blank" class="btn btn-xs btn-outline-light" style="font-size: 11px;">View Audit</a>
                </div>
                <div>
                    <div class="cmp-row"><span>Total Pieces Sold</span><strong class="font-monospace" id="sPieces">0 Pcs</strong></div>
                    <div class="cmp-row"><span>Gross Sale Value</span><strong class="font-monospace" id="sGrossSale">Rs 0.00</strong></div>
                    <div class="cmp-row"><span>(-) Customer Discount Passed</span><strong class="font-monospace" style="color:#b45309;" id="sCustDisc">Rs 0.00</strong></div>
                    <div class="cmp-row"><span>(+) Sales Tax / Further Tax</span><strong class="font-monospace" id="sTax">Rs 0.00</strong></div>
                    <div class="cmp-row" style="background: #f0fdf4;"><span class="fw-bold text-success">Net Sale Receivable</span><strong class="font-monospace text-success fs-6" id="sNetSale">Rs 0.00</strong></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Reconciliation & Liabilities Comparison --}}
    <div class="cmp-card">
        <div class="cmp-hdr" style="background: #0f172a; border-bottom: 3px solid #a855f7;">
            <span><i class="fas fa-scale-balanced text-warning me-2"></i>3. RECONCILIATION SUMMARY (LIABILITIES &amp; MARGIN)</span>
            <a href="{{ route('report.balance_sheet') }}" target="_blank" class="btn btn-xs btn-outline-light" style="font-size: 11px;">Open Balance Sheet</a>
        </div>
        <div class="row g-0">
            <div class="col-md-4 border-end">
                <div class="cmp-row"><span>Customer Discount Pool (Purchase)</span><strong class="font-monospace" id="cCustPool">Rs 0.00</strong></div>
                <div class="cmp-row"><span>(-) Customer Discount Given (Sale)</span><strong class="font-monospace text-success" id="cCustGiven">Rs 0.00</strong></div>
                <div class="cmp-row" style="background: #fffbeb;"><span class="fw-bold" style="color:#b45309;">Remaining Customer Liability</span><strong class="font-monospace" style="color:#b45309;" id="cRemCust">Rs 0.00</strong></div>
            </div>
            <div class="col-md-4 border-end">
                <div class="cmp-row"><span>Return / Claims Liability</span><strong class="font-monospace text-danger" id="cRetLiab">Rs 0.00</strong></div>
                <div class="cmp-row" style="background: #fef2f2;"><span class="fw-bold text-danger">Total Other Discount Liabilities</span><strong class="font-monospace text-danger" id="cTotLiab">Rs 0.00</strong></div>
            </div>
            <div class="col-md-4">
                <div class="cmp-row"><span>Own Margin Pool (Realized on Sale)</span><strong class="font-monospace" style="color:#7e22ce;" id="cOwnPool">Rs 0.00</strong></div>
                <div class="cmp-row"><span>Operating Expenses</span><strong class="font-monospace text-danger" id="cExpenses">Rs 0.00</strong></div>
                <div class="cmp-row"><span class="fw-bold">Sales Status</span><span id="cSalesStatus" class="badge bg-secondary">No Sales</span></div>
            </div>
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

    function loadComparison() {
        $.get("{{ route('report.sale_purchase_comparison.fetch') }}", {
            date_from: $('#date_from').val(),
            date_to: $('#date_to').val()
        }, function(res) {
            let p = res.purchase || {};
            let s = res.sale || {};
            let c = res.comparison || {};
            window._cmpData = { p, s, c };

            $('#pGrossTp').text(fmt(p.gross_tp));
            $('#pOwnMargin').text(fmt(p.own_margin));
            $('#pTax').text(fmt(p.purchase_tax));
            $('#pAdvTax').text(fmt(p.adv_tax));
            $('#pStockAsset').text(fmt(p.stock_value_asset));
            $('#pCustDisc').text(fmt(p.customer_disc));
            $('#pRetClaims').text(fmt(p.return_claims));
            $('#pNetPayable').text(fmt(p.net_payable));

            $('#sPieces').text(parseFloat(s.pieces || 0).toLocaleString() + ' Pcs');
            $('#sGrossSale').text(fmt(s.gross_sale));
            $('#sCustDisc').text(fmt(s.customer_disc));
            $('#sTax').text(fmt(s.tax_amount));
            $('#sNetSale').text(fmt(s.net_sale));

            $('#cCustPool').text(fmt(c.customer_disc_pool));
            $('#cCustGiven').text(fmt(c.customer_disc_given));
            $('#cRemCust').text(fmt(c.remaining_customer_liability));
            $('#cRetLiab').text(fmt(c.return_claims_liability));
            $('#cTotLiab').text(fmt(c.total_other_liabilities));
            $('#cOwnPool').text(fmt(c.own_margin_pool));
            $('#cExpenses').text(fmt(c.operating_expenses));
            $('#cSalesStatus').html(c.has_sales ? '<span class="badge bg-success">Sales Active</span>' : '<span class="badge bg-secondary">No Sales Yet</span>');
        });
    }

    $('#btnSearch').click(loadComparison);
    $('#btnReset').click(function() {
        $('#date_from, #date_to').val('');
        $('#btnExportExcel').click(function() {
        let d = window._cmpData;
        if (!d) { alert('No data to export'); return; }
        let csv = [
            'Section,Metric,Amount',
            `Purchase,Gross Trade Price (TP),${d.p.gross_tp || 0}`,
            `Purchase,Own Margin (Dist Disc%),${d.p.own_margin || 0}`,
            `Purchase,Purchase Tax,${d.p.purchase_tax || 0}`,
            `Purchase,Adv Tax (0.1%),${d.p.adv_tax || 0}`,
            `Purchase,Stock Value (Asset Side),${d.p.stock_value_asset || 0}`,
            `Purchase,Customer Discount Pool (Liability),${d.p.customer_disc || 0}`,
            `Purchase,Return / Claims Pool (Liability),${d.p.return_claims || 0}`,
            `Purchase,Vendor Net Payable,${d.p.net_payable || 0}`,
            `Sale,Total Pieces Sold,${d.s.pieces || 0}`,
            `Sale,Gross Sale Value,${d.s.gross_sale || 0}`,
            `Sale,Customer Discount Passed,${d.s.customer_disc || 0}`,
            `Sale,Sales Tax / Further Tax,${d.s.tax_amount || 0}`,
            `Sale,Net Sale Receivable,${d.s.net_sale || 0}`,
            `Reconciliation,Remaining Customer Liability,${d.c.remaining_customer_liability || 0}`,
            `Reconciliation,Return / Claims Liability,${d.c.return_claims_liability || 0}`,
            `Reconciliation,Total Other Discount Liabilities,${d.c.total_other_liabilities || 0}`,
            `Reconciliation,Own Margin Pool,${d.c.own_margin_pool || 0}`,
            `Reconciliation,Operating Expenses,${d.c.operating_expenses || 0}`
        ];
        let blob = new Blob(['\uFEFF' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        let a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'sale_vs_purchase_comparison_' + new Date().toISOString().slice(0,10) + '.csv';
        a.click();
    });

    loadComparison();
    });

    $('#btnExportExcel').click(function() {
        let d = window._cmpData;
        if (!d) { alert('No data to export'); return; }
        let csv = [
            'Section,Metric,Amount',
            `Purchase,Gross Trade Price (TP),${d.p.gross_tp || 0}`,
            `Purchase,Own Margin (Dist Disc%),${d.p.own_margin || 0}`,
            `Purchase,Purchase Tax,${d.p.purchase_tax || 0}`,
            `Purchase,Adv Tax (0.1%),${d.p.adv_tax || 0}`,
            `Purchase,Stock Value (Asset Side),${d.p.stock_value_asset || 0}`,
            `Purchase,Customer Discount Pool (Liability),${d.p.customer_disc || 0}`,
            `Purchase,Return / Claims Pool (Liability),${d.p.return_claims || 0}`,
            `Purchase,Vendor Net Payable,${d.p.net_payable || 0}`,
            `Sale,Total Pieces Sold,${d.s.pieces || 0}`,
            `Sale,Gross Sale Value,${d.s.gross_sale || 0}`,
            `Sale,Customer Discount Passed,${d.s.customer_disc || 0}`,
            `Sale,Sales Tax / Further Tax,${d.s.tax_amount || 0}`,
            `Sale,Net Sale Receivable,${d.s.net_sale || 0}`,
            `Reconciliation,Remaining Customer Liability,${d.c.remaining_customer_liability || 0}`,
            `Reconciliation,Return / Claims Liability,${d.c.return_claims_liability || 0}`,
            `Reconciliation,Total Other Discount Liabilities,${d.c.total_other_liabilities || 0}`,
            `Reconciliation,Own Margin Pool,${d.c.own_margin_pool || 0}`,
            `Reconciliation,Operating Expenses,${d.c.operating_expenses || 0}`
        ];
        let blob = new Blob(['\uFEFF' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        let a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'sale_vs_purchase_comparison_' + new Date().toISOString().slice(0,10) + '.csv';
        a.click();
    });

    loadComparison();
});
</script>
@endsection
