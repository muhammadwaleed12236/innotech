@forelse ($customers as $c)
    @php
        $isBoth = (($c->party_type ?? '') === 'both' || !empty($c->linked_vendor_id));
        $isActive = strtolower((string) ($c->status ?? 'active')) === 'active';
        $bal = (float) ($c->previous_balance ?? 0);
        $custCode = trim((string) ($c->customer_id ?? '')) ?: ('C-' . str_pad((string) $c->id, 4, '0', STR_PAD_LEFT));
        $initial = strtoupper(mb_substr(trim((string) ($c->customer_name ?? 'C')), 0, 1)) ?: 'C';
    @endphp
    <tr id="customer-row-{{ $c->id }}"
        class="cust-clickable-row"
        data-id="{{ $c->id }}"
        title="Click row to view full customer details">
        <td>
            <span class="c-code-pill">{{ $custCode }}</span>
        </td>
        <td>
            <div class="cust-identity-inline">
                <span class="cust-avatar-sm">{{ $initial }}</span>
                <span class="cust-name-text font-weight-bold text-dark" title="{{ $c->customer_name }}">
                    {{ $c->customer_name }}
                </span>
                @if($isBoth)
                    <span class="c-pill c-pill-both" title="Party linked as Customer &amp; Vendor">
                        <i class="fas fa-sync-alt"></i> Both
                    </span>
                @endif
                @if(!empty($c->customer_type))
                    <span class="c-pill c-pill-type">{{ $c->customer_type }}</span>
                @endif
            </div>
        </td>
        <td>
            @if(!empty($c->mobile))
                <span class="c-phone-inline"><i class="fas fa-phone-alt text-primary mr-1"></i>{{ $c->mobile }}</span>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td>
            @if(!empty($c->city) || !empty($c->province))
                <div class="c-loc-inline">
                    @if(!empty($c->city))
                        <span class="c-city-text" title="{{ $c->area ? ($c->city . ' · ' . $c->area) : $c->city }}">
                            <i class="fas fa-map-marker-alt text-primary mr-1"></i>{{ $c->city }}
                        </span>
                    @endif
                    @if(!empty($c->province))
                        <span class="c-pill c-pill-prov">{{ $c->province }}</span>
                    @endif
                </div>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td class="text-right font-weight-bold {{ $bal > 0 ? 'text-danger' : ($bal < 0 ? 'text-success' : 'text-muted') }}" style="font-variant-numeric: tabular-nums;">
            Rs. {{ number_format($bal, 2) }}
        </td>
        <td class="text-center">
            @if($isActive)
                <span class="c-status-pill c-status-active">Active</span>
            @else
                <span class="c-status-pill c-status-inactive">Inactive</span>
            @endif
        </td>
        <td class="text-right pr-3">
            <div class="cust-row-actions">
                <button type="button"
                    class="btn-action btn-view btn-view-customer"
                    data-id="{{ $c->id }}"
                    title="View Full Details">
                    <i class="fas fa-eye"></i>
                </button>
                @can('customers.view')
                    <a href="{{ route('customer.payments') }}"
                        class="btn-action btn-pay"
                        title="Customer Payments">
                        <i class="fas fa-money-bill-wave"></i>
                    </a>
                @endcan
                @can('customers.edit')
                    <a href="{{ route('customers.edit', $c->id) }}"
                        class="btn-action btn-edit"
                        title="Edit Customer">
                        <i class="fas fa-edit"></i>
                    </a>
                    <a href="{{ route('customers.toggleStatus', $c->id) }}"
                        class="btn-action btn-toggle"
                        title="{{ $isActive ? 'Deactivate Customer' : 'Activate Customer' }}">
                        <i class="fas {{ $isActive ? 'fa-toggle-on text-success' : 'fa-toggle-off text-muted' }}" style="font-size: 0.95rem;"></i>
                    </a>
                @endcan
                @can('customers.delete')
                    <button type="button"
                        class="btn-action btn-delete btn-delete-customer"
                        data-url="{{ route('customers.destroy', $c->id) }}"
                        data-name="{{ $c->customer_name }}"
                        title="Delete Customer">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                @endcan
            </div>
        </td>
    </tr>
@empty
    <tr class="empty-row">
        <td colspan="7" class="text-center py-5">
            <div class="text-muted">
                <i class="fas fa-users fa-2x mb-2 text-secondary" style="opacity: 0.35;"></i>
                <div class="font-weight-bold" style="font-size: 0.95rem;">No Customers Found</div>
                <small>Try adjusting your search or filter criteria.</small>
            </div>
        </td>
    </tr>
@endforelse
