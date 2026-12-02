@extends('admin_panel.layout.app')

@section('content')
@php
    $companyName = \App\Models\Setting::get('company_name', config('app.name', 'MS SALEEM & CO'));
    $companyAddr = \App\Models\Setting::get('company_address', '');
    $companyPhone = \App\Models\Setting::get('company_phone', '');
    $retStatus = strtolower((string) ($return->status ?? 'posted'));
    $retType = strtolower((string) ($return->return_type ?? 'fresh'));
    $cust = $return->customer;
    $custName = $cust->customer_name ?? $cust->name ?? ($return->walkin_name ?: 'Walk-in Customer');
    $custCode = $cust->customer_id ?? '';
    $custMobile = $cust->mobile ?? '';
    $custCity = trim((string) (($cust->area ? $cust->area . ', ' : '') . ($cust->city ?? '')));

    $itemTaxSum = $return->items->sum(fn($it) => (float)($it->sales_tax_amount ?? 0) + (float)($it->mrp_amount ?? 0) + (float)($it->further_tax_amount ?? 0));
    $hasAnyItemTax = $itemTaxSum > 0;
@endphp

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    .sr-view-page {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        padding-bottom: 40px;
    }

    .sr-topbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #dc2626;
        border-radius: 12px;
        padding: 12px 18px;
        margin-bottom: 14px;
        box-shadow: 0 1px 6px rgba(15, 23, 42, 0.03);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .sr-title-group {
        display: flex;
        align-items: center;
        gap: 11px;
    }
    .sr-title-icon {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: linear-gradient(135deg, #dc2626, #b91c1c);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        box-shadow: 0 3px 8px rgba(220, 38, 38, 0.25);
        flex-shrink: 0;
    }
    .sr-title {
        font-weight: 800;
        font-size: 1.1rem;
        color: #0f172a;
        margin: 0;
        line-height: 1.2;
    }
    .sr-sub {
        font-size: 0.78rem;
        color: #64748b;
        margin-top: 2px;
    }

    .sr-doc-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 14px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .sr-doc-banner {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #ffffff;
        padding: 18px 24px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .sr-company-name {
        font-weight: 800;
        font-size: 1.18rem;
        letter-spacing: -0.01em;
        color: #ffffff;
    }
    .sr-company-meta {
        font-size: 0.76rem;
        color: rgba(255, 255, 255, 0.72);
        margin-top: 2px;
    }
    .sr-voucher-badge {
        background: rgba(220, 38, 38, 0.22);
        border: 1px solid rgba(248, 113, 113, 0.45);
        color: #fecaca;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 3px 10px;
        border-radius: 999px;
        display: inline-block;
        margin-bottom: 4px;
    }
    .sr-voucher-no {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 1.15rem;
        font-weight: 800;
        color: #ffffff;
    }

    .sr-info-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        padding: 18px 24px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .sr-info-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 15px;
    }
    .sr-info-heading {
        font-size: 0.69rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.055em;
        color: #64748b;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 6px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .sr-kv {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 8px;
        font-size: 0.81rem;
        margin-bottom: 4px;
    }
    .sr-kv:last-child { margin-bottom: 0; }
    .sr-k { color: #64748b; font-weight: 500; white-space: nowrap; }
    .sr-v { color: #0f172a; font-weight: 600; text-align: right; word-break: break-word; }

    .sr-items-wrap {
        padding: 18px 24px 12px 24px;
    }
    .sr-section-hdr {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    .sr-section-title {
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #334155;
        margin: 0;
    }
    .sr-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-bottom: 0;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .sr-table thead th {
        background: #f1f5f9;
        color: #334155;
        font-size: 0.71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.045em;
        padding: 9px 11px;
        border-bottom: 1.5px solid #e2e8f0;
        white-space: nowrap;
    }
    .sr-table tbody td {
        padding: 9px 11px;
        font-size: 0.82rem;
        color: #1e293b;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-variant-numeric: tabular-nums;
    }
    .sr-table tbody tr:last-child td { border-bottom: none; }
    .sr-table tbody tr:hover td { background: #f8fafc; }

    .sr-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.69rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .sr-pill-fresh   { background: #dcfce7; color: #166534; }
    .sr-pill-damage  { background: #fee2e2; color: #991b1b; }
    .sr-pill-posted  { background: #dbeafe; color: #1e40af; }

    .sr-bottom-grid {
        display: grid;
        grid-template-columns: 1.2fr 0.9fr;
        gap: 18px;
        padding: 12px 24px 22px 24px;
        align-items: start;
    }
    .sr-remarks-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 3px solid #4f46e5;
        border-radius: 9px;
        padding: 12px 15px;
    }
    .sr-summary-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 18px;
    }
    .sr-sum-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.83rem;
        padding: 5px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-variant-numeric: tabular-nums;
    }
    .sr-sum-row:last-child { border-bottom: none; }
    .sr-sum-net {
        margin-top: 6px;
        padding: 9px 12px;
        border-radius: 8px;
        background: #fef2f2;
        border: 1px solid #fecaca;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 800;
        color: #b91c1c;
        font-size: 0.96rem;
        font-variant-numeric: tabular-nums;
    }

    @media (max-width: 991px) {
        .sr-info-grid { grid-template-columns: 1fr; }
        .sr-bottom-grid { grid-template-columns: 1fr; }
    }

    @media print {
        .no-print,
        .rt_nav_header,
        nav,
        header,
        .footer-area {
            display: none !important;
        }
        .app-page-body {
            padding-top: 0 !important;
            padding-bottom: 0 !important;
        }
        body { background: #ffffff !important; }
        .sr-view-page { padding: 0 !important; }
        .sr-doc-card {
            border: none !important;
            box-shadow: none !important;
        }
        .sr-doc-banner {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .sr-info-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        }
        .sr-bottom-grid {
            grid-template-columns: 1.2fr 0.9fr !important;
        }
    }
</style>

<div class="sr-view-page container-fluid px-3 px-md-4 pt-3">

    {{-- Top Action Bar --}}
    <div class="sr-topbar no-print">
        <div class="sr-title-group">
            <span class="sr-title-icon"><i class="fas fa-undo-alt"></i></span>
            <div>
                <h4 class="sr-title">Sale Return / Credit Note</h4>
                <div class="sr-sub">
                    Voucher <strong>{{ $return->return_invoice }}</strong>
                    @if($return->sale)
                        &middot; Orig Invoice:
                        <a href="{{ route('sales.invoice', $return->sale->id) }}" target="_blank" class="text-primary font-weight-bold">
                            {{ $return->sale->invoice_no ?: ('#' . $return->sale->id) }}
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button" class="btn btn-primary btn-sm px-3 font-weight-bold" onclick="window.print()" style="height: 34px; border-radius: 8px;">
                <i class="fas fa-print mr-1"></i> Print Credit Note
            </button>
            <a href="{{ route('sale.return.index') }}" class="btn btn-light border btn-sm px-3 font-weight-bold" style="height: 34px; border-radius: 8px; display:inline-flex; align-items:center;">
                <i class="fas fa-arrow-left mr-1"></i> Back to Returns
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-3 no-print" role="alert" style="border-radius: 9px;">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="outline: none;"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif

    {{-- Executive Return Voucher Document --}}
    <div class="sr-doc-card">

        {{-- Document Header Banner --}}
        <div class="sr-doc-banner">
            <div>
                <div class="sr-company-name">{{ $companyName }}</div>
                @if($companyAddr || $companyPhone)
                    <div class="sr-company-meta">
                        {{ $companyAddr }}@if($companyAddr && $companyPhone) &middot; @endif{{ $companyPhone }}
                    </div>
                @endif
            </div>
            <div class="text-right">
                <span class="sr-voucher-badge">Sale Return / Credit Note</span>
                <div class="sr-voucher-no">{{ $return->return_invoice }}</div>
                <div style="font-size: 0.75rem; color: rgba(255,255,255,0.75);">
                    Date: {{ $return->return_date ? \Carbon\Carbon::parse($return->return_date)->format('d/m/Y') : '—' }}
                </div>
            </div>
        </div>

        {{-- Context Info Cards --}}
        <div class="sr-info-grid">
            {{-- Customer --}}
            <div class="sr-info-box">
                <div class="sr-info-heading"><i class="fas fa-store text-primary"></i> Customer Details</div>
                <div class="sr-kv">
                    <span class="sr-k">Name</span>
                    <span class="sr-v">{{ $custName }}</span>
                </div>
                @if($custCode)
                <div class="sr-kv">
                    <span class="sr-k">Code</span>
                    <span class="sr-v">{{ $custCode }}</span>
                </div>
                @endif
                @if($custMobile)
                <div class="sr-kv">
                    <span class="sr-k">Mobile</span>
                    <span class="sr-v">{{ $custMobile }}</span>
                </div>
                @endif
                @if($custCity)
                <div class="sr-kv">
                    <span class="sr-k">Location</span>
                    <span class="sr-v">{{ $custCity }}</span>
                </div>
                @endif
            </div>

            {{-- Return Reference --}}
            <div class="sr-info-box">
                <div class="sr-info-heading"><i class="fas fa-file-invoice text-danger"></i> Return Reference</div>
                <div class="sr-kv">
                    <span class="sr-k">Return Inv #</span>
                    <span class="sr-v text-danger">{{ $return->return_invoice }}</span>
                </div>
                <div class="sr-kv">
                    <span class="sr-k">Orig. Sale Inv #</span>
                    <span class="sr-v">
                        @if($return->sale)
                            <a href="{{ route('sales.invoice', $return->sale->id) }}" target="_blank" class="text-primary">
                                {{ $return->sale->invoice_no ?: ('#' . $return->sale->id) }}
                            </a>
                        @else
                            Direct Return
                        @endif
                    </span>
                </div>
                <div class="sr-kv">
                    <span class="sr-k">Warehouse</span>
                    <span class="sr-v">{{ $return->warehouse->warehouse_name ?? $return->warehouse->name ?? 'N/A' }}</span>
                </div>
                <div class="sr-kv">
                    <span class="sr-k">Status / Type</span>
                    <span class="sr-v">
                        <span class="sr-pill sr-pill-posted">{{ strtoupper($retStatus) }}</span>
                        <span class="sr-pill {{ $retType === 'fresh' ? 'sr-pill-fresh' : 'sr-pill-damage' }}">{{ ucfirst($retType) }}</span>
                    </span>
                </div>
            </div>

            {{-- Settlement Snapshot --}}
            <div class="sr-info-box">
                <div class="sr-info-heading"><i class="fas fa-wallet text-success"></i> Settlement Status</div>
                <div class="sr-kv">
                    <span class="sr-k">Total Credit Note</span>
                    <span class="sr-v text-primary">Rs. {{ number_format((float) $return->net_amount, 2) }}</span>
                </div>
                <div class="sr-kv">
                    <span class="sr-k">Cash/Bank Refunded</span>
                    <span class="sr-v text-success">Rs. {{ number_format((float) $return->paid, 2) }}</span>
                </div>
                <div class="sr-kv">
                    <span class="sr-k">Ledger Credit Bal.</span>
                    <span class="sr-v {{ (float) $return->balance > 0 ? 'text-danger' : 'text-success' }}">
                        Rs. {{ number_format((float) $return->balance, 2) }}
                    </span>
                </div>
                <div class="sr-kv">
                    <span class="sr-k">Returned Items</span>
                    <span class="sr-v">{{ $return->items->count() }} line(s)</span>
                </div>
            </div>
        </div>

        {{-- Returned Items Table --}}
        <div class="sr-items-wrap">
            <div class="sr-section-hdr">
                <h6 class="sr-section-title"><i class="fas fa-boxes text-danger mr-1"></i> Returned Items Breakdown</h6>
                <span class="badge badge-light border text-muted px-2 py-1" style="font-size: 0.72rem;">
                    Total Qty: {{ number_format((float) $return->items->sum('qty'), 0) }} Pcs
                </span>
            </div>

            <div class="table-responsive">
                <table class="table sr-table">
                    <thead>
                        <tr>
                            <th style="width: 36px;" class="text-center">#</th>
                            <th>Product / Packaging</th>
                            <th class="text-center" style="width: 85px;">Condition</th>
                            <th class="text-center" style="width: 70px;">Cartons</th>
                            <th class="text-center" style="width: 70px;">Loose</th>
                            <th class="text-center" style="width: 85px;">Total Pcs</th>
                            <th class="text-right" style="width: 95px;">Rate / Pc</th>
                            <th class="text-right" style="width: 95px;">Discount</th>
                            @if($hasAnyItemTax)
                                <th class="text-right" style="width: 95px;">Tax</th>
                            @endif
                            <th class="text-right" style="width: 115px;">Line Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($return->items as $index => $item)
                            @php
                                $variant = [];
                                if (!empty($item->color)) {
                                    $b64Decoded = base64_decode($item->color, true);
                                    if ($b64Decoded !== false) {
                                        $json = json_decode($b64Decoded, true);
                                        if (is_array($json)) $variant = $json;
                                    }
                                    if (empty($variant)) {
                                        $json = json_decode($item->color, true);
                                        if (is_array($json)) $variant = $json;
                                    }
                                }
                                $vName = $variant['name'] ?? '';
                                $vSize = $variant['size'] ?? ($variant['size_val'] ?? '');
                                $vColor = $variant['color'] ?? ($variant['color_val'] ?? '');
                                $itemCond = strtolower((string) ($item->return_type ?? $retType));
                                $rowTax = (float) ($item->sales_tax_amount ?? 0) + (float) ($item->mrp_amount ?? 0) + (float) ($item->further_tax_amount ?? 0);
                            @endphp
                            <tr>
                                <td class="text-center text-muted font-weight-bold">{{ $index + 1 }}</td>
                                <td>
                                    <div class="font-weight-bold text-dark">
                                        {{ $item->product_name ?: ($item->product->item_name ?? $item->product->product_name ?? 'N/A') }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        @if(!empty($item->product->item_code ?? $item->product->product_code ?? null))
                                            <span>{{ $item->product->item_code ?? $item->product->product_code }}</span>
                                        @endif
                                        @if (!empty($vName))
                                            <span class="badge badge-light border text-dark ml-1">
                                                {{ $vName }}@if($vSize || $vColor) ({{ trim($vSize . ' ' . $vColor) }})@endif
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="sr-pill {{ $itemCond === 'fresh' ? 'sr-pill-fresh' : 'sr-pill-damage' }}">
                                        {{ ucfirst($itemCond) }}
                                    </span>
                                </td>
                                <td class="text-center">{{ (int) $item->boxes }}</td>
                                <td class="text-center">{{ (int) $item->loose_pieces }}</td>
                                <td class="text-center font-weight-bold text-dark">{{ number_format((float) $item->qty, 0) }}</td>
                                <td class="text-right">{{ number_format((float) $item->price, 2) }}</td>
                                <td class="text-right text-danger">
                                    @if((float)$item->item_discount > 0)
                                        -{{ number_format((float) $item->item_discount, 2) }}
                                    @else
                                        0.00
                                    @endif
                                </td>
                                @if($hasAnyItemTax)
                                    <td class="text-right text-success">
                                        {{ $rowTax > 0 ? '+' . number_format($rowTax, 2) : '0.00' }}
                                    </td>
                                @endif
                                <td class="text-right font-weight-bold text-dark">
                                    Rs. {{ number_format((float) $item->line_total, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $hasAnyItemTax ? 10 : 9 }}" class="text-center py-4 text-muted">
                                    No returned items found on this voucher.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Bottom Notes & Financial Reconciliation --}}
        <div class="sr-bottom-grid">
            <div>
                @if ($return->remarks)
                    <div class="sr-remarks-box mb-3">
                        <div class="sr-info-heading mb-1" style="border:none; padding:0;"><i class="fas fa-comment-alt text-primary"></i> Return Reason / Remarks</div>
                        <p class="mb-0 text-dark" style="font-size: 0.84rem;">{{ $return->remarks }}</p>
                    </div>
                @endif
                <div class="text-muted" style="font-size: 0.74rem; line-height: 1.6;">
                    <div><i class="fas fa-check-circle text-success mr-1"></i> Fresh condition items are restored to warehouse sellable stock.</div>
                    <div><i class="fas fa-info-circle text-primary mr-1"></i> Credit balance adjusts Customer Receivable Ledger automatically.</div>
                </div>
            </div>

            <div class="sr-summary-card">
                <div class="sr-info-heading mb-2"><i class="fas fa-calculator text-success"></i> Financial Summary</div>
                <div class="sr-sum-row">
                    <span class="text-muted">Return Gross Amount</span>
                    <span class="font-weight-bold text-dark">Rs. {{ number_format((float) $return->bill_amount, 2) }}</span>
                </div>
                <div class="sr-sum-row">
                    <span class="text-muted">
                        Item Discount Reversal
                        @if(((float)($return->total_reg_discount ?? 0) + (float)($return->total_sp_discount ?? 0)) > 0)
                            <small class="d-block text-muted" style="font-size: 0.68rem;">
                                (Reg: {{ number_format((float)($return->total_reg_discount ?? 0), 2) }} | Spl: {{ number_format((float)($return->total_sp_discount ?? 0), 2) }})
                            </small>
                        @endif
                    </span>
                    <span class="font-weight-bold text-danger">-Rs. {{ number_format((float) $return->item_discount, 2) }}</span>
                </div>
                @if((float) ($return->extra_discount ?? 0) > 0)
                <div class="sr-sum-row">
                    <span class="text-muted">Extra Discount Share</span>
                    <span class="font-weight-bold text-danger">-Rs. {{ number_format((float) $return->extra_discount, 2) }}</span>
                </div>
                @endif
                @if((float) ($return->total_sales_tax ?? 0) > 0)
                <div class="sr-sum-row">
                    <span class="text-muted">Sales Tax / MRP Tax Refund</span>
                    <span class="font-weight-bold text-success">+Rs. {{ number_format((float) $return->total_sales_tax, 2) }}</span>
                </div>
                @endif
                @if((float) ($return->total_further_tax ?? 0) > 0)
                <div class="sr-sum-row">
                    <span class="text-muted">Further Tax (URC) Refund</span>
                    <span class="font-weight-bold text-success">+Rs. {{ number_format((float) $return->total_further_tax, 2) }}</span>
                </div>
                @endif
                @if((float) ($return->total_adv_tax ?? 0) > 0)
                <div class="sr-sum-row">
                    <span class="text-muted">Advance Tax Refund</span>
                    <span class="font-weight-bold text-success">+Rs. {{ number_format((float) $return->total_adv_tax, 2) }}</span>
                </div>
                @endif

                <div class="sr-sum-net">
                    <span>Net Credit Note</span>
                    <span>Rs. {{ number_format((float) $return->net_amount, 2) }}</span>
                </div>

                <div class="sr-sum-row mt-2">
                    <span class="text-muted">Refund Paid</span>
                    <span class="font-weight-bold text-success">Rs. {{ number_format((float) $return->paid, 2) }}</span>
                </div>
                <div class="sr-sum-row">
                    <span class="text-muted">Customer Credit Balance</span>
                    <span class="font-weight-bold {{ (float) $return->balance > 0 ? 'text-danger' : 'text-success' }}">
                        Rs. {{ number_format((float) $return->balance, 2) }}
                    </span>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
