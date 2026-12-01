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
    @endphp
    <div class="vendor-mcard vendor-clickable-row"
        id="mcard-{{ $v->id }}"
        data-id="{{ $v->id }}"
        data-vendor='@json($vPayload)'
        data-ledger-url="{{ route('vendor.ledger', $v->id) }}">
        <div class="vendor-mcard-hdr">
            <div class="vendor-identity-inline">
                <span class="vendor-avatar-sm">{{ strtoupper(substr($v->name, 0, 1)) }}</span>
                <div>
                    <div class="vendor-mcard-title">{{ $v->name }}</div>
                    @if(($v->party_type ?? '') === 'both' || !empty($v->linked_customer_id))
                        <span class="v-pill v-pill-both mt-1">Both</span>
                    @endif
                </div>
            </div>
            <span class="badge bg-light text-dark border">#{{ $key + 1 }}</span>
        </div>

        <div class="vendor-mcard-details">
            @if ($v->phone)
                <div><i class="fas fa-phone mr-2 text-primary"></i><strong>Phone:</strong> {{ $v->phone }}</div>
            @endif
            @if ($v->province)
                <div><i class="fas fa-map mr-2 text-primary"></i><strong>Province:</strong> {{ $v->province }}</div>
            @endif
            @if ($v->city)
                <div><i class="fas fa-map-marker-alt mr-2 text-primary"></i><strong>City:</strong> {{ $v->city }}</div>
            @endif
            <div><i class="fas fa-wallet mr-2 text-success"></i><strong>Opening Balance:</strong> <span class="text-success font-weight-bold">Rs. {{ number_format((float) $v->opening_balance, 2) }}</span></div>
        </div>

        <div class="vendor-mcard-actions">
            <button type="button"
                class="btn btn-sm btn-outline-secondary view-vendor-btn"
                data-id="{{ $v->id }}"
                data-vendor='@json($vPayload)'
                data-ledger-url="{{ route('vendor.ledger', $v->id) }}"
                style="border-radius: 8px;">
                <i class="fas fa-eye mr-1"></i> View
            </button>
            @can('vendors.edit')
                <button type="button"
                    class="btn btn-sm btn-outline-success edit-btn"
                    data-id="{{ $v->id }}"
                    data-vendor='@json($vPayload)'
                    style="border-radius: 8px;">
                    <i class="fas fa-edit mr-1"></i> Edit
                </button>
            @endcan
            @can('vendors.delete')
                <button type="button"
                    class="btn btn-sm btn-outline-danger delete-vendor-btn"
                    data-url="{{ url('vendor/delete/' . $v->id) }}"
                    data-name="{{ $v->name }}"
                    style="border-radius: 8px;">
                    <i class="fas fa-trash-alt mr-1"></i> Delete
                </button>
            @endcan
        </div>
    </div>
@empty
    <div class="text-center py-4 text-muted">
        No vendors found.
    </div>
@endforelse
