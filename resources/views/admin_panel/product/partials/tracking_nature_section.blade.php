@php
    $curTracking = in_array(($trackingType ?? 'simple'), ['simple', 'batch', 'serial'], true) ? $trackingType : 'simple';
    $batchList = $batches ?? collect();
    $serialList = $serials ?? collect();
@endphp

<style>
    .tracking-nature-card {
        background: #f8fafd;
        border: 1px solid #dbeafe !important;
        border-radius: 12px;
    }
    .tracking-options-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    @media (max-width: 767px) {
        .tracking-options-grid {
            grid-template-columns: 1fr;
        }
    }
    .tracking-option-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        background: #ffffff;
        cursor: pointer;
        transition: all .15s ease;
        text-align: left;
        width: 100%;
    }
    .tracking-option-card:hover {
        border-color: #93c5fd;
        background: #f8fafc;
    }
    .tracking-option-card.is-active {
        border-color: #2563eb;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
    .tracking-option-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
        background: #f1f5f9;
        color: #475569;
    }
    .tracking-option-card.is-active .tracking-option-icon {
        background: #2563eb;
        color: #ffffff;
    }
    .tracking-option-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .tracking-option-sub {
        font-size: 11px;
        color: #64748b;
        line-height: 1.25;
        margin-top: 2px;
    }
</style>

<div class="col-12 mt-2">
    <div class="card border p-3 shadow-none tracking-nature-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div>
                <label class="form-label-pro fw-bold mb-0 text-primary">
                    <i class="fas fa-barcode me-1"></i>Product Tracking Nature
                </label>
                <small class="text-muted ms-2" style="font-size: 11px;">
                    Simple, Batch-wise ya Serial / IMEI-wise tracking select karein
                </small>
            </div>
            <span class="badge bg-primary text-white" style="font-size: 0.68rem;">Simple / Batch / Serial</span>
        </div>

        <input type="hidden" name="tracking_type" id="product_tracking_type" value="{{ $curTracking }}">

        <div class="tracking-options-grid mb-3">
            <button type="button" class="tracking-option-card {{ $curTracking === 'simple' ? 'is-active' : '' }}" data-tracking="simple">
                <span class="tracking-option-icon"><i class="fas fa-box"></i></span>
                <span>
                    <span class="d-block tracking-option-title">Simple / Standard</span>
                    <span class="d-block tracking-option-sub">Quantity only (Pcs / Cartons)</span>
                </span>
            </button>

            <button type="button" class="tracking-option-card {{ $curTracking === 'batch' ? 'is-active' : '' }}" data-tracking="batch">
                <span class="tracking-option-icon"><i class="fas fa-layer-group"></i></span>
                <span>
                    <span class="d-block tracking-option-title">Batch-wise</span>
                    <span class="d-block tracking-option-sub">Batch No, MFG &amp; Expiry Dates</span>
                </span>
            </button>

            <button type="button" class="tracking-option-card {{ $curTracking === 'serial' ? 'is-active' : '' }}" data-tracking="serial">
                <span class="tracking-option-icon"><i class="fas fa-barcode"></i></span>
                <span>
                    <span class="d-block tracking-option-title">Serial / IMEI-wise</span>
                    <span class="d-block tracking-option-sub">Unique Serial / IMEI per piece</span>
                </span>
            </button>
        </div>

        {{-- Simple Info Box --}}
        <div id="simpleTrackingInfo" style="{{ $curTracking === 'simple' ? '' : 'display:none;' }}">
            <div class="border rounded-3 p-3 bg-white d-flex align-items-center gap-3" style="border-color: #e2e8f0 !important;">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                    <i class="fas fa-box"></i>
                </div>
                <div>
                    <div class="fw-bold text-dark small">Standard Quantity Tracking Active</div>
                    <div class="text-muted" style="font-size: 11.5px;">Stock is tracked by total pieces/cartons without batch or serial numbers. Click <b>Batch-wise</b> above to manage Batch No, MFG &amp; Expiry dates.</div>
                </div>
            </div>
        </div>

        {{-- Batch-wise Setup Table --}}
        <div id="batchTrackingFields" style="{{ $curTracking === 'batch' ? '' : 'display:none;' }}">
            <div class="border rounded-3 p-2 px-3 bg-white" style="border-color: #bae6fd !important;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="fw-bold small text-primary">
                        <i class="fas fa-layer-group me-1"></i>Batch-wise Setup (Batch No, MFG &amp; Expiry Dates)
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2 fw-bold" id="btnAddBatchRow" style="font-size: 11px;">
                        <i class="fas fa-plus me-1"></i> Add Batch
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 12px;">
                        <thead class="table-light">
                            <tr>
                                <th>Batch Number</th>
                                <th>MFG Date</th>
                                <th>Expiry Date</th>
                                <th style="width: 100px;">Qty (Pcs)</th>
                                <th style="width: 40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="batchRowsBody">
                            @forelse($batchList as $b)
                                <tr>
                                    <td>
                                        <input type="hidden" name="batch_id[]" value="{{ $b->id }}">
                                        <input type="text" class="form-control form-control-sm font-monospace" name="batch_no[]" value="{{ $b->batch_no }}" placeholder="e.g. B-2026-001">
                                    </td>
                                    <td><input type="date" class="form-control form-control-sm" name="batch_mfg_date[]" value="{{ $b->mfg_date ? \Carbon\Carbon::parse($b->mfg_date)->format('Y-m-d') : '' }}"></td>
                                    <td><input type="date" class="form-control form-control-sm" name="batch_expiry_date[]" value="{{ $b->expiry_date ? \Carbon\Carbon::parse($b->expiry_date)->format('Y-m-d') : '' }}"></td>
                                    <td><input type="number" step="any" min="0" class="form-control form-control-sm text-end" name="batch_qty[]" value="{{ (float)$b->qty }}"></td>
                                    <td class="text-center"><span class="text-muted" title="Existing Batch"><i class="fas fa-lock" style="font-size: 11px;"></i></span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td>
                                        <input type="hidden" name="batch_id[]" value="">
                                        <input type="text" class="form-control form-control-sm font-monospace" name="batch_no[]" placeholder="e.g. B-2026-001">
                                    </td>
                                    <td><input type="date" class="form-control form-control-sm" name="batch_mfg_date[]"></td>
                                    <td><input type="date" class="form-control form-control-sm" name="batch_expiry_date[]"></td>
                                    <td><input type="number" step="any" min="0" class="form-control form-control-sm text-end" name="batch_qty[]" value="0"></td>
                                    <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger btn-remove-batch p-0 px-1">&times;</button></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Serial-wise Panel --}}
        <div id="serialTrackingFields" style="{{ $curTracking === 'serial' ? '' : 'display:none;' }}">
            <div class="border rounded-3 p-2 px-3 bg-white" style="border-color: #bbf7d0 !important;">
                <div class="fw-bold small text-success mb-1">
                    <i class="fas fa-barcode me-1"></i>Serial / IMEI-wise Setup (Add Opening / New IMEIs - Optional)
                </div>
                <textarea class="form-control form-control-sm font-monospace" name="initial_serials" rows="2" placeholder="Scan or paste Serial / IMEI numbers (one per line or comma-separated)..."></textarea>
                @if($serialList->isNotEmpty())
                    <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-1 align-items-center">
                        <span class="small fw-bold text-muted me-1">Existing ({{ $serialList->count() }}):</span>
                        @foreach($serialList->take(25) as $sr)
                            <span class="badge {{ $sr->status === 'available' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }} font-monospace" style="font-size: 10.5px;">
                                {{ $sr->serial_number }} ({{ $sr->status }})
                            </span>
                        @endforeach
                        @if($serialList->count() > 25)
                            <span class="small text-muted">+{{ $serialList->count() - 25 }} more</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const trackingInput = document.getElementById('product_tracking_type');
    const simpleBox = document.getElementById('simpleTrackingInfo');
    const batchBox = document.getElementById('batchTrackingFields');
    const serialBox = document.getElementById('serialTrackingFields');
    const optionCards = document.querySelectorAll('.tracking-option-card');
    const btnAddBatch = document.getElementById('btnAddBatchRow');
    const batchBody = document.getElementById('batchRowsBody');

    function syncTrackingNature(val) {
        if (!val) val = 'simple';
        if (trackingInput) trackingInput.value = val;
        optionCards.forEach(c => {
            c.classList.toggle('is-active', c.getAttribute('data-tracking') === val);
        });
        if (simpleBox) simpleBox.style.display = (val === 'simple') ? '' : 'none';
        if (batchBox) batchBox.style.display = (val === 'batch') ? '' : 'none';
        if (serialBox) serialBox.style.display = (val === 'serial') ? '' : 'none';
    }

    optionCards.forEach(card => {
        card.addEventListener('click', function() {
            syncTrackingNature(this.getAttribute('data-tracking'));
        });
    });

    if (btnAddBatch && batchBody) {
        btnAddBatch.addEventListener('click', function() {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <input type="hidden" name="batch_id[]" value="">
                    <input type="text" class="form-control form-control-sm font-monospace" name="batch_no[]" placeholder="e.g. B-2026-001">
                </td>
                <td><input type="date" class="form-control form-control-sm" name="batch_mfg_date[]"></td>
                <td><input type="date" class="form-control form-control-sm" name="batch_expiry_date[]"></td>
                <td><input type="number" step="any" min="0" class="form-control form-control-sm text-end" name="batch_qty[]" value="0"></td>
                <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger btn-remove-batch p-0 px-1">&times;</button></td>
            `;
            batchBody.appendChild(tr);
        });

        batchBody.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-remove-batch');
            if (!btn) return;
            const tr = btn.closest('tr');
            if (batchBody.querySelectorAll('tr').length > 1) {
                tr.remove();
            } else {
                tr.querySelectorAll('input[type="text"], input[type="date"]').forEach(el => el.value = '');
                tr.querySelectorAll('input[type="number"]').forEach(el => el.value = '0');
            }
        });
    }

    syncTrackingNature(trackingInput ? trackingInput.value : 'simple');
});
</script>
