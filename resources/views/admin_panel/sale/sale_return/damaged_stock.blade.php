@extends('admin_panel.layout.app')

@section('content')
<div class="main-content">
    <div class="main-content-inner">
        <div class="container-fluid py-4">

            <!-- Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div>
                    <h4 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <i class="fas fa-biohazard text-danger"></i> Damaged, Expired &amp; Non-Sellable Return Stock
                    </h4>
                    <p class="text-muted mb-0 small">Managed separately from sellable warehouse stock so damaged/expired items are never sold by mistake.</p>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary px-3 fw-medium" href="{{ route('sale.return.index') }}">
                        <i class="fas fa-undo-alt me-1"></i> All Sale Returns
                    </a>
                    <a class="btn btn-danger px-3 fw-medium" href="{{ route('sale.return.create') }}">
                        <i class="fas fa-plus me-1"></i> New Direct Return
                    </a>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-3" role="alert">
                    <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert" data-bs-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
            @endif

            <!-- KPI Cards -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-4 bg-white p-3 h-100">
                        <span class="text-muted small fw-bold text-uppercase">Damage Returns</span>
                        <h4 class="fw-bold text-warning mb-0 mt-1">{{ number_format($summary['damage_qty']) }} pcs</h4>
                        <small class="text-muted">Value: Rs. {{ number_format($summary['damage_val'], 2) }}</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-4 bg-white p-3 h-100">
                        <span class="text-muted small fw-bold text-uppercase">Expired Returns</span>
                        <h4 class="fw-bold text-danger mb-0 mt-1">{{ number_format($summary['expired_qty']) }} pcs</h4>
                        <small class="text-muted">Value: Rs. {{ number_format($summary['expired_val'], 2) }}</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-4 bg-white p-3 h-100">
                        <span class="text-muted small fw-bold text-uppercase">Near Expiry / Defective</span>
                        <h4 class="fw-bold text-secondary mb-0 mt-1">{{ number_format($summary['other_qty']) }} pcs</h4>
                        <small class="text-muted">Value: Rs. {{ number_format($summary['other_val'], 2) }}</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-4 bg-white p-3 h-100">
                        <span class="text-muted small fw-bold text-uppercase">Pending Action Value</span>
                        <h4 class="fw-bold text-primary mb-0 mt-1">Rs. {{ number_format($summary['pending_val'], 2) }}</h4>
                        <small class="text-muted">Awaiting Claim / Dispose / Restore</small>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="card border-0 shadow-sm rounded-4 bg-white p-3 mb-3">
                <form method="GET" action="{{ route('sale.return.damaged_stock') }}" class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Search Product</label>
                        <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Item name or code...">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">Return Type</label>
                        <select name="return_type" class="form-select form-select-sm form-control form-control-sm">
                            <option value="">All Types</option>
                            <option value="damage" {{ request('return_type') === 'damage' ? 'selected' : '' }}>Damage</option>
                            <option value="expired" {{ request('return_type') === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="near_expiry" {{ request('return_type') === 'near_expiry' ? 'selected' : '' }}>Near Expiry</option>
                            <option value="defective" {{ request('return_type') === 'defective' ? 'selected' : '' }}>Defective</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm form-control form-control-sm">
                            <option value="">All Statuses</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="claimed_to_vendor" {{ request('status') === 'claimed_to_vendor' ? 'selected' : '' }}>Claimed to Vendor</option>
                            <option value="disposed" {{ request('status') === 'disposed' ? 'selected' : '' }}>Disposed / Written Off</option>
                            <option value="restored_to_fresh" {{ request('status') === 'restored_to_fresh' ? 'selected' : '' }}>Restored to Fresh</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold">Filter</button>
                        <a href="{{ route('sale.return.damaged_stock') }}" class="btn btn-light border btn-sm">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0" style="font-size: 0.86rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Return #</th>
                                <th>Date</th>
                                <th>Product</th>
                                <th>Customer</th>
                                <th class="text-center">Type</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Value (Rs.)</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Manage Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                                <tr>
                                    <td class="fw-bold text-danger">
                                        @if($item->saleReturn)
                                            <a href="{{ route('sale.return.view', $item->saleReturn->id) }}" class="text-danger text-decoration-none">
                                                {{ $item->saleReturn->return_invoice }}
                                            </a>
                                        @else
                                            #{{ $item->sale_return_id }}
                                        @endif
                                    </td>
                                    <td>{{ $item->created_at ? $item->created_at->format('d-M-Y') : '-' }}</td>
                                    <td>
                                        <div class="fw-bold">{{ $item->product->item_name ?? 'Product' }}</div>
                                        <small class="text-muted">{{ $item->product->item_code ?? '' }}</small>
                                    </td>
                                    <td>{{ $item->customer->customer_name ?? 'Walking Customer' }}</td>
                                    <td class="text-center">
                                        @if($item->return_type === 'expired')
                                            <span class="badge bg-danger text-white">Expired</span>
                                        @elseif($item->return_type === 'damage')
                                            <span class="badge bg-warning text-dark">Damage</span>
                                        @else
                                            <span class="badge bg-secondary text-white">{{ ucfirst(str_replace('_', ' ', $item->return_type)) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold">{{ number_format($item->qty, 2) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($item->total_value, 2) }}</td>
                                    <td class="text-center">
                                        @if($item->status === 'pending')
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        @elseif($item->status === 'claimed_to_vendor')
                                            <span class="badge bg-info text-white">Claimed to Vendor</span>
                                        @elseif($item->status === 'disposed')
                                            <span class="badge bg-dark text-white">Disposed</span>
                                        @elseif($item->status === 'restored_to_fresh')
                                            <span class="badge bg-success text-white">Restored to Fresh</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($item->status !== 'restored_to_fresh')
                                        <form method="POST" action="{{ route('sale.return.damaged_stock.status', $item->id) }}" class="d-inline-flex gap-1">
                                            @csrf
                                            <button type="submit" name="status" value="claimed_to_vendor" class="btn btn-outline-info btn-sm" title="Mark Claimed to Vendor">Claim</button>
                                            <button type="submit" name="status" value="disposed" class="btn btn-outline-dark btn-sm" title="Write Off / Dispose">Dispose</button>
                                            <button type="submit" name="status" value="restored_to_fresh" class="btn btn-outline-success btn-sm" title="Move back to Fresh Sellable Stock" onclick="return confirm('Restore this item back to Fresh Sellable Stock?')">Restore Fresh</button>
                                        </form>
                                        @else
                                            <span class="text-success small fw-bold"><i class="fas fa-check-circle"></i> In Sellable Stock</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">No damaged or expired return items found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
