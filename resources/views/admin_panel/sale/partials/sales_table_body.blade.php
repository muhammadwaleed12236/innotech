@forelse ($sales as $sale)
    @php
        $pNames = 'N/A';
        if ($sale->items && $sale->items->count() > 0) {
            $pNames = $sale->items
                ->map(fn($item) => optional($item->product)->item_name ?? ($item->product_name ?? 'Item'))
                ->implode(', ');
        } elseif ($sale->product) {
            $pNames = $sale->product;
        }

        $isExchange = \Illuminate\Support\Str::startsWith((string) $sale->reference, 'Exchange for');
        $statusHtml = '<span class="s-pill s-pill-draft">Draft</span>';

        if ($sale->sale_status === 'posted') {
            if ($sale->is_booking) {
                $statusHtml = '<span class="s-pill s-pill-posted"><i class="fas fa-check-circle"></i> Confirmed</span>';
            } elseif ($isExchange) {
                $statusHtml = '<span class="s-pill s-pill-exchange"><i class="fas fa-exchange-alt"></i> Exchange</span>';
            } else {
                $statusHtml = '<span class="s-pill s-pill-posted">Posted</span>';
            }
        } elseif ($sale->sale_status === 'booked') {
            $statusHtml = '<span class="s-pill s-pill-booked"><i class="fas fa-bookmark"></i> Booked</span>';
        } elseif ($sale->sale_status === 'quotation') {
            $statusHtml = '<span class="s-pill s-pill-quot"><i class="fas fa-file-alt"></i> Quotation</span>';
        } elseif ($sale->sale_status === 'returned' || $sale->sale_status == 1) {
            $statusHtml = '<span class="s-pill s-pill-returned">Returned</span>';
        } elseif ($sale->sale_status === null) {
            $statusHtml = '<span class="s-pill s-pill-posted">Sale</span>';
        }

        $inline_val = $sale->items ? (float) $sale->items->sum('discount_amount') : 0.0;
        $add_val = (float) ($sale->total_extradiscount ?? 0);
        $total_disc = $inline_val + $add_val;

        $bill_amount = $sale->total_bill_amount > 0 ? (float) $sale->total_bill_amount : (float) $sale->per_total;
        $gross_subtotal = $bill_amount + $inline_val;

        $collected = (float) $sale->cash - (float) $sale->change;
        $refunded = 0.0;
        if ($isExchange && $collected <= 0) {
            $refundPayment = \App\Models\CustomerPayment::where('note', 'Refund Paid for POS Exchange #' . $sale->invoice_no)->first();
            if ($refundPayment) {
                $refunded = (float) $refundPayment->amount;
            }
        }

        $custName = optional($sale->customer_relation)->customer_name ?? 'Walk-in / N/A';
        $custInitial = strtoupper(mb_substr(trim($custName), 0, 1)) ?: 'C';
        $qtyDisplay = $sale->total_items > 0 ? $sale->total_items : ($sale->qty ?? 0);
    @endphp

    <tr class="sale-row-clickable" data-invoice-url="{{ route('sales.invoice', $sale->id) }}" title="Click row to open invoice">
        <td class="pl-3">
            <div class="d-flex align-items-center" style="gap: 6px;">
                <a href="{{ route('sales.invoice', $sale->id) }}" class="s-inv-code">
                    {{ $sale->invoice_no ?: ('#' . $sale->id) }}
                </a>
                {!! $statusHtml !!}
            </div>
            @if(!empty($sale->reference) || ($sale->returns && $sale->returns->count() > 0))
                <div class="d-flex align-items-center mt-1" style="gap: 5px; font-size: 0.7rem;">
                    @if(!empty($sale->reference))
                        <span class="text-muted text-truncate" style="max-width: 130px;" title="M.Bill / Ref: {{ $sale->reference }}">
                            Ref: {{ $sale->reference }}
                        </span>
                    @endif
                    @if($sale->returns && $sale->returns->count() > 0)
                        @php
                            $retSum = (float) $sale->returns->sum('net_amount');
                        @endphp
                        @if($sale->sale_status === 'returned' || $sale->sale_status == 1 || $retSum >= ((float)$sale->total_net - 0.05))
                            <span class="badge badge-danger px-1 py-0" style="font-size: 0.65rem;">Ret: Rs. {{ number_format($retSum, 0) }}</span>
                        @else
                            <span class="badge badge-warning text-dark px-1 py-0" style="font-size: 0.65rem;">Partial Ret. (-{{ number_format($retSum, 0) }})</span>
                        @endif
                    @endif
                </div>
            @endif
        </td>
        <td>
            <div class="s-cust-inline">
                <span class="s-avatar-sm">{{ $custInitial }}</span>
                <span class="s-cust-name font-weight-bold text-dark" title="{{ $custName }}">{{ $custName }}</span>
            </div>
        </td>
        <td>
            <span class="s-items-preview" title="{{ $pNames }}">
                {{ \Illuminate\Support\Str::limit($pNames, 34) }}
            </span>
        </td>
        <td class="text-center font-weight-bold text-dark" style="font-variant-numeric: tabular-nums;">
            {{ number_format((float) $qtyDisplay, 0) }}
        </td>
        <td class="text-right text-dark" style="font-variant-numeric: tabular-nums;">
            Rs. {{ number_format($gross_subtotal, 2) }}
        </td>
        <td class="text-right" style="font-variant-numeric: tabular-nums;">
            @if($total_disc > 0)
                <span class="text-danger font-weight-bold">Rs. {{ number_format($total_disc, 2) }}</span>
                @if($add_val > 0 && $inline_val > 0)
                    <small class="d-block text-muted" style="font-size: 0.68rem;">+{{ number_format($add_val, 0) }} add</small>
                @endif
            @else
                <span class="text-muted">0.00</span>
            @endif
        </td>
        <td class="text-right font-weight-bold" style="font-variant-numeric: tabular-nums;">
            @if ($isExchange)
                @if ($collected > 0)
                    <span class="text-success">Rs. {{ number_format($collected, 2) }}</span>
                @elseif ($refunded > 0)
                    <span class="text-danger">-Rs. {{ number_format($refunded, 2) }}</span>
                @else
                    <span class="text-muted">Rs. 0.00</span>
                @endif
            @else
                <span class="text-success">Rs. {{ number_format((float) $sale->total_net, 2) }}</span>
            @endif
        </td>
        <td class="text-nowrap text-muted" style="font-size: 0.79rem;">
            {{ $sale->created_at ? $sale->created_at->format('d/m/Y') : '—' }}
        </td>
        <td class="pr-3 text-right">
            <div class="s-row-actions">
                <button type="button"
                    class="btn-action btn-view btn-view-sale-modal"
                    data-id="{{ $sale->id }}"
                    title="Quick View Sale Details &amp; Taxes">
                    <i class="fas fa-eye"></i>
                </button>
                @can('sales.view')
                    <a href="{{ route('sales.invoice', $sale->id) }}"
                        target="_blank"
                        class="btn-action btn-print"
                        title="Print / View Invoice">
                        <i class="fas fa-print"></i>
                    </a>
                @endcan
                <div class="dropdown d-inline-block">
                    <button class="btn-action btn-more dropdown-toggle"
                        type="button"
                        data-toggle="dropdown"
                        data-bs-toggle="dropdown"
                        data-display="static"
                        aria-expanded="false"
                        title="More Actions">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right border-0 shadow-lg rounded-3">
                        @if ($sale->sale_status === 'quotation')
                            @can('sales.create')
                                <li>
                                    <form action="{{ route('sales.confirm', $sale->id) }}" method="POST" class="confirm-booking-form mb-0">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-success d-flex align-items-center py-2 font-weight-bold confirm-booking-btn">
                                            <i class="fas fa-check-circle fa-fw mr-2"></i> Convert to Sale
                                        </button>
                                    </form>
                                </li>
                            @endcan
                            @can('sales.edit')
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.edit', $sale->id) }}?type=quotation">
                                        <i class="fas fa-edit text-primary fa-fw mr-2"></i> Edit Quotation
                                    </a>
                                </li>
                            @endcan
                            @can('sales.view')
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.invoice', $sale->id) }}" target="_blank">
                                        <i class="fas fa-file-invoice text-info fa-fw mr-2"></i> Print Quotation
                                    </a>
                                </li>
                            @endcan
                            @can('sales.delete')
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <button type="button" class="dropdown-item text-danger d-flex align-items-center py-2 font-weight-bold btn-delete-sale"
                                        data-id="{{ $sale->id }}"
                                        data-invoice="{{ $sale->invoice_no ?: ('#' . $sale->id) }}"
                                        data-is-quotation="1">
                                        <i class="fas fa-trash-alt fa-fw mr-2"></i> Delete Quotation
                                    </button>
                                </li>
                            @endcan
                        @else
                            @can('sales.edit')
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.edit', $sale->id) }}">
                                        <i class="fas fa-edit text-primary fa-fw mr-2"></i> {{ ($sale->source ?? 'invoice') === 'pos' ? 'Edit (Simple)' : 'Edit Invoice' }}
                                    </a>
                                </li>
                                @if (($sale->source ?? 'invoice') === 'pos')
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('pos.index') }}?edit_id={{ $sale->id }}">
                                            <i class="fas fa-cash-register text-success fa-fw mr-2"></i> Edit (POS Sale)
                                        </a>
                                    </li>
                                @endif
                            @endcan

                            @if (in_array($sale->sale_status, ['draft', 'booked']))
                                @can('sales.create')
                                    <li>
                                        <form action="{{ route('sales.confirm', $sale->id) }}" method="POST" class="confirm-booking-form mb-0">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-success d-flex align-items-center py-2 font-weight-bold confirm-booking-btn">
                                                <i class="fas fa-check-circle fa-fw mr-2"></i> Confirm to Post
                                            </button>
                                        </form>
                                    </li>
                                @endcan
                            @endif

                            <li><hr class="dropdown-divider my-1"></li>

                            @can('sales.view')
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.invoice', $sale->id) }}" target="_blank">
                                        <i class="fas fa-file-invoice text-info fa-fw mr-2"></i> View Invoice
                                    </a>
                                </li>
                                @if (($sale->source ?? 'invoice') === 'pos')
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.invoice', $sale->id) }}?print=letterhead" target="_blank">
                                            <i class="fas fa-file-alt text-primary fa-fw mr-2"></i> Print (Letterhead)
                                        </a>
                                    </li>
                                @endif
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.invoice', ['id' => $sale->id, 'type' => 'estimate']) }}" target="_blank">
                                        <i class="fas fa-calculator text-secondary fa-fw mr-2"></i> View Estimate
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.dc', $sale->id) }}" target="_blank">
                                        <i class="fas fa-shipping-fast text-warning fa-fw mr-2"></i> Delivery Challan (DC)
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.dc_thermal', $sale->id) }}" target="_blank">
                                        <i class="fas fa-truck text-muted fa-fw mr-2"></i> DC Thermal
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('sales.receipt', $sale->id) }}" target="_blank">
                                        <i class="fas fa-receipt text-success fa-fw mr-2"></i> Receipt
                                    </a>
                                </li>
                            @endcan

                            @if ($sale->sale_status !== 'returned')
                                @can('sales.create')
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="{{ route('sale.return.show', $sale->id) }}">
                                            <i class="fas fa-undo fa-fw mr-2"></i> Return Sale
                                        </a>
                                    </li>
                                @endcan
                            @endif

                            @can('sales.delete')
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <button type="button" class="dropdown-item text-danger d-flex align-items-center py-2 font-weight-bold btn-delete-sale"
                                        data-id="{{ $sale->id }}"
                                        data-invoice="{{ $sale->invoice_no ?: ('#' . $sale->id) }}"
                                        data-is-quotation="0">
                                        <i class="fas fa-trash-alt fa-fw mr-2"></i> Delete Invoice
                                    </button>
                                </li>
                            @endcan
                        @endif
                    </ul>
                </div>
            </div>
        </td>
    </tr>
@empty
    <tr class="empty-row">
        <td colspan="9" class="text-center py-5">
            <div class="text-muted">
                <i class="fas fa-file-invoice fa-2x mb-2 text-secondary" style="opacity: 0.35;"></i>
                <div class="font-weight-bold" style="font-size: 0.95rem;">No Sales Invoices Found</div>
                <small>Try adjusting your status tab, date range, or search filters.</small>
            </div>
        </td>
    </tr>
@endforelse
