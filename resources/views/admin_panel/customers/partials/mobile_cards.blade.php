@forelse ($customers as $c)
    @php
        $isBoth = (($c->party_type ?? '') === 'both' || !empty($c->linked_vendor_id));
        $isActive = strtolower((string) ($c->status ?? 'active')) === 'active';
        $bal = (float) ($c->previous_balance ?? 0);
        $custCode = trim((string) ($c->customer_id ?? '')) ?: ('C-' . str_pad((string) $c->id, 4, '0', STR_PAD_LEFT));
    @endphp
    <div class="cust-mcard cust-clickable-row" id="cust-mcard-{{ $c->id }}" data-id="{{ $c->id }}">
        <div class="cust-mcard-hdr">
            <div>
                <div class="d-flex align-items-center" style="gap: 6px;">
                    <span class="c-code-pill">{{ $custCode }}</span>
                    <span class="cust-mcard-title">{{ $c->customer_name }}</span>
                </div>
                <div class="mt-1 d-flex flex-wrap" style="gap: 4px;">
                    @if($isBoth)
                        <span class="c-pill c-pill-both"><i class="fas fa-sync-alt"></i> Both</span>
                    @endif
                    @if(!empty($c->customer_type))
                        <span class="c-pill c-pill-type">{{ $c->customer_type }}</span>
                    @endif
                    @if(!empty($c->province))
                        <span class="c-pill c-pill-prov">{{ $c->province }}</span>
                    @endif
                </div>
            </div>
            <div class="text-right">
                <span class="font-weight-bold d-block {{ $bal > 0 ? 'text-danger' : 'text-muted' }}" style="font-size: 0.9rem;">
                    Rs. {{ number_format($bal, 2) }}
                </span>
                <span class="c-status-pill {{ $isActive ? 'c-status-active' : 'c-status-inactive' }}" style="margin-top: 2px;">
                    {{ $isActive ? 'Active' : 'Inactive' }}
                </span>
            </div>
        </div>

        <div class="cust-mcard-details">
            <div><i class="fas fa-phone-alt text-primary mr-2"></i>{{ $c->mobile ?: 'No phone' }}</div>
            <div><i class="fas fa-map-marker-alt text-primary mr-2"></i>{{ $c->city ?: 'No city' }}{{ !empty($c->area) ? ' · ' . $c->area : '' }}</div>
        </div>

        <div class="cust-mcard-actions">
            <button type="button" class="btn btn-sm btn-outline-primary btn-view-customer" data-id="{{ $c->id }}">
                <i class="fas fa-eye mr-1"></i> Details
            </button>
            @can('customers.edit')
                <a href="{{ route('customers.edit', $c->id) }}" class="btn btn-sm btn-outline-dark">
                    <i class="fas fa-edit mr-1"></i> Edit
                </a>
            @endcan
            @can('customers.view')
                <a href="{{ route('customer.payments') }}" class="btn btn-sm btn-outline-info">
                    <i class="fas fa-money-bill-wave mr-1"></i> Pay
                </a>
            @endcan
        </div>
    </div>
@empty
    <div class="text-center py-5 text-muted">
        <i class="fas fa-users fa-2x mb-2" style="opacity: 0.35;"></i>
        <div class="font-weight-bold">No Customers Found</div>
        <small>Try adjusting your search or filter criteria.</small>
    </div>
@endforelse
