@extends('layouts.app')

@section('content')
<style>
    .tx-card {
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 4px 20px var(--shadow-color);
    }
    .tx-card thead th {
        color: var(--accent);
        font-size: 0.82rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        border-bottom: 1px solid var(--border);
        background: var(--surface-2);
    }
    .filter-input {
        background: var(--input-bg);
        border: 1px solid var(--input-border);
        color: var(--input-text);
        padding: 8px 16px;
        border-radius: 10px;
    }
    .filter-input:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(255, 46, 85, 0.12);
    }
    .filter-input option { background: var(--input-bg); color: var(--input-text); }

    .live-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(239, 68, 68, 0.12);
        border: 1px solid rgba(239, 68, 68, 0.4);
        padding: 5px 16px;
        border-radius: 50px;
        color: var(--accent);
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        animation: pulse-badge 2s infinite;
    }
    .live-dot {
        width: 8px;
        height: 8px;
        background: var(--accent);
        border-radius: 50%;
        animation: blink 1s infinite;
    }
    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.2; }
    }
    @keyframes pulse-badge {
        0%, 100% { box-shadow: 0 0 5px rgba(239, 68, 68, 0.3); }
        50% { box-shadow: 0 0 20px rgba(239, 68, 68, 0.6); }
    }
</style>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h1 class="h3 mb-0" style="color: var(--accent); text-shadow: 0 0 8px var(--accent), 0 0 20px var(--accent);">
            Transaction History
        </h1>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="live-badge">
                <span class="live-dot"></span>
                <span id="last-updated">LIVE</span>
            </span>
            <button class="btn btn-outline-secondary" onclick="window.print()">Print</button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <!-- Filters (branch selector is owner/admin only; staff see only their branch's data) -->
    <div class="tx-card mb-4 p-3">
        <div class="row g-3 align-items-end">
            @if(in_array(Auth::user()->role, ['owner', 'admin']))
            <div class="col-md-3">
                <label class="form-label text-muted small">Branch</label>
                <select id="branch-filter" name="branch_id" class="form-select filter-input">
                    <option value="">All Branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                            {{ $branch->branch_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-3">
                <label class="form-label text-muted small">From Date</label>
                <input type="date" id="start-date" name="start_date" class="form-control filter-input" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label text-muted small">To Date</label>
                <input type="date" id="end-date" name="end_date" class="form-control filter-input" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="button" id="reset-filters" class="btn btn-outline-secondary">Reset</button>
            </div>
        </div>
    </div>

    <div class="tx-card table-responsive">
        <table class="table table-borderless align-middle mb-0">
            <thead>
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Date & Time</th>
                    <th class="px-4 py-3">Branch</th>
                    <th class="px-4 py-3">Cashier</th>
                    <th class="px-4 py-3">Items</th>
                    <th class="px-4 py-3">Payment</th>
                    <th class="px-4 py-3 text-end">Total</th>
                    <th class="px-4 py-3 text-center">Receipt</th>
                </tr>
            </thead>
            <tbody id="tx-tbody">
                @forelse($sales as $sale)
                    <tr>
                        <td class="px-4 py-3 text-cyan-300 fw-bold">#{{ $sale->id }}</td>
                        <td class="px-4 py-3">
                            <div>{{ $sale->created_at->format('M d, Y') }}</div>
                            <small class="text-secondary">{{ $sale->created_at->format('h:i A') }}</small>
                        </td>
                        <td class="px-4 py-3">{{ $sale->branch->branch_name ?? 'N/A' }}</td>
                        <td class="px-4 py-3">{{ $sale->user->name ?? 'N/A' }}</td>
                        <td class="px-4 py-3">
                            <ul class="list-unstyled mb-0 small">
                                @foreach($sale->items as $item)
                                    <li>{{ $item->quantity }}x {{ $item->product->name ?? 'Unknown' }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-uppercase small">{{ $sale->payment_method ?? 'cash' }}</span>
                        </td>
                        <td class="px-4 py-3 text-end text-success fw-semibold">
                            ₱{{ number_format($sale->total_amount, 2) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('pos.receipt', $sale) }}" target="_blank" rel="noopener"
                               class="btn btn-sm btn-outline-info" title="View / print receipt">
                                <i class="bi bi-receipt"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-5">No transactions found.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot id="tx-tfoot">
                <tr>
                    <th colspan="6" class="px-4 py-3 text-end" style="color:var(--text);">Grand Total (all filtered):</th>
                    <th class="px-4 py-3 text-end fw-bold" style="color:var(--green);">₱{{ number_format($grandTotal ?? 0, 2) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 px-1" id="tx-pagination-wrap">
        <div class="small text-muted" id="tx-page-info">
            @if($sales->total() > 0)
                Showing {{ $sales->firstItem() }}–{{ $sales->lastItem() }} of {{ $sales->total() }} transactions
            @else
                No transactions
            @endif
        </div>
        <div id="tx-pagination-links">
            {{ $sales->links() }}
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const branchFilter = document.getElementById('branch-filter');
    const startDate = document.getElementById('start-date');
    const endDate = document.getElementById('end-date');
    const resetBtn = document.getElementById('reset-filters');

    function applyFilters() {
        const params = new URLSearchParams();
        if (branchFilter && branchFilter.value) params.set('branch_id', branchFilter.value);
        if (startDate && startDate.value) params.set('start_date', startDate.value);
        if (endDate && endDate.value) params.set('end_date', endDate.value);
        // reset to page 1 when filters change
        const qs = params.toString();
        window.location.href = '{{ route("reports.transaction-history") }}' + (qs ? '?' + qs : '');
    }

    function resetFilters() {
        window.location.href = '{{ route("reports.transaction-history") }}';
    }

    if (branchFilter) branchFilter.addEventListener('change', applyFilters);
    if (startDate) startDate.addEventListener('change', applyFilters);
    if (endDate) endDate.addEventListener('change', applyFilters);
    if (resetBtn) resetBtn.addEventListener('click', resetFilters);
});
</script>
@endsection
