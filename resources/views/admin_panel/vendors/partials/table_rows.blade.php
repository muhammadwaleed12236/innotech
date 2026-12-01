@forelse ($vendors as $key => $v)
    @php
        $vPayload = [
            'id' => $v->id,
            'name' => $v->name,
            'party_type' => $v->party_type,
            'linked_customer_id' => $v->linked_customer_id,
            'phone' => $v->phone,
            'email' => $v->email,
            'cnic' => $v->cnic,
            'ntn_number' => $v->ntn_number,
            'strn_number' => $v->strn_number,
            'opening_balance' => $v->opening_balance,
            'province' => $v->province,
            'city' => $v->city,
            'area' => $v->area,
            'address' => $v->address,
        ];
        $isBoth = (($v->party_type ?? '') === 'both' || !empty($v->linked_customer_id));
    @endphp
    <tr id="vendor-row-{{ $v->id }}"
        class="vendor-clickable-row"
        data-id="{{ $v->id }}"
        data-vendor='@json($vPayload)'
        data-ledger-url="{{ route('vendor.ledger', $v->id) }}"
        title="Click row to view full vendor details">
        <td class="text-center font-weight-bold text-muted">{{ $key + 1 }}</td>
        <td>
            <div class="vendor-identity-inline">
                <span class="vendor-avatar-sm">{{ strtoupper(substr($v->name, 0, 1)) }}</span>
                <span class="vendor-name-text font-weight-bold text-dark">{{ $v->name }}</span>
                @if($isBoth)
                    <span class="v-pill v-pill-both" title="Party linked as both Vendor &amp; Customer">
                        <i class="fas fa-sync-alt"></i> Both
                    </span>
                @endif
            </div>
        </td>
        <td>
            @if ($v->phone)
                <span class="v-phone-inline"><i class="fas fa-phone-alt text-primary mr-1"></i>{{ $v->phone }}</span>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td>
            @if($v->province)
                <span class="v-pill v-pill-prov">{{ $v->province }}</span>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td>
            @if($v->city)
                <span class="v-city-inline"><i class="fas fa-map-marker-alt text-primary mr-1"></i>{{ $v->city }}</span>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td class="text-right font-weight-bold {{ (float)$v->opening_balance > 0 ? 'text-success' : 'text-muted' }}" style="font-variant-numeric: tabular-nums;">
            Rs. {{ number_format((float) $v->opening_balance, 2) }}
        </td>
        <td class="text-right pr-3">
            <div class="vendor-row-actions">
                <button type="button"
                    class="btn-action btn-view view-vendor-btn"
                    data-id="{{ $v->id }}"
                    data-vendor='@json($vPayload)'
                    data-ledger-url="{{ route('vendor.ledger', $v->id) }}"
                    title="View Full Details">
                    <i class="fas fa-eye"></i>
                </button>
                <a href="{{ route('vendor.ledger', $v->id) }}" class="btn-action btn-ledger" title="View Journal Ledger">
                    <i class="fas fa-book-open"></i>
                </a>
                @can('vendors.edit')
                    <button type="button"
                        class="btn-action btn-edit edit-btn"
                        data-id="{{ $v->id }}"
                        data-vendor='@json($vPayload)'
                        title="Edit Vendor">
                        <i class="fas fa-edit"></i>
                    </button>
                @endcan
                @can('vendors.delete')
                    <button type="button"
                        class="btn-action btn-delete delete-vendor-btn"
                        data-url="{{ url('vendor/delete/' . $v->id) }}"
                        data-name="{{ $v->name }}"
                        title="Delete Vendor">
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
                <i class="fas fa-truck fa-2x mb-2 text-secondary" style="opacity: 0.35;"></i>
                <div class="font-weight-bold" style="font-size: 0.95rem;">No Vendors Found</div>
                <small>Try adjusting your search or filter criteria.</small>
            </div>
        </td>
    </tr>
@endforelse
