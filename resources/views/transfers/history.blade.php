@extends('layouts.app')

@section('content')
<style>
    .hist-staff-notice{
        background:rgba(0,229,255,.06);
        border:1px solid rgba(0,229,255,.28);
        color:#a5f3fc;
        border-radius:14px;
        font-size:.9rem;
    }
    .hist-owner-notice{
        background:rgba(0,255,136,.06);
        border:1px solid rgba(0,255,136,.28);
        color:#b7ffd8;
        border-radius:14px;
        font-size:.9rem;
    }

    /* ---------- Dark themed records card ---------- */
    .hist-card{
        background:rgba(30,41,59,.88);
        backdrop-filter:blur(14px);
        border:1px solid rgba(0,229,255,.2);
        border-radius:20px;
        box-shadow:0 0 20px rgba(0,229,255,.08), 0 0 40px rgba(124,58,237,.08);
        overflow:hidden;
    }
    .hist-card-header{
        color:#e2e8f0;
        font-weight:700;
        font-size:1.05rem;
        letter-spacing:.5px;
        padding:18px 22px;
        background:rgba(15,23,42,.35);
        border-bottom:1px solid rgba(148,163,184,.18);
    }
    .hist-card-body{ padding:0; }

    .hist-table{
        width:100%;
        margin:0;
        border-collapse:separate;
        border-spacing:0;
        color:#cbd5e1;
    }
    .hist-table thead{
        background:linear-gradient(90deg,#111827,#1e293b);
    }
    .hist-table thead th{
        color:var(--cyan);
        font-size:.75rem;
        font-weight:600;
        letter-spacing:.08em;
        text-transform:uppercase;
        padding:14px 16px;
        border-bottom:1px solid rgba(0,229,255,.2);
        white-space:nowrap;
    }
    .hist-table thead th.text-right{ text-align:right; }
    .hist-table tbody td{
        padding:14px 16px;
        font-size:.875rem;
        color:#cbd5e1;
        border-bottom:1px solid rgba(148,163,184,.1);
    }
    .hist-table tbody tr{ transition:background .25s ease; }
    .hist-table tbody tr:hover{ background:rgba(0,229,255,.06); }
    .hist-table tbody tr:last-child td{ border-bottom:none; }
    .hist-table .hist-product{ color:#f1f5f9; font-weight:500; }
    .hist-table .hist-date{ color:var(--muted); }
    .hist-table .hist-qty{
        color:var(--green);
        font-weight:700;
        text-align:right;
    }
    .hist-empty{ color:var(--muted); }
    [data-theme="light"] .hist-card{background:#fff;}
    [data-theme="light"] .hist-card-header{color:var(--text);background:var(--surface-2);}
    [data-theme="light"] .hist-table{color:var(--text);}
    [data-theme="light"] .hist-table thead{background:var(--surface-2);}
    [data-theme="light"] .hist-table tbody td{color:var(--text);border-bottom-color:var(--border2);}
    [data-theme="light"] .hist-table .hist-product{color:var(--text);}
    [data-theme="light"] .hist-staff-notice{color:#0f766e;background:rgba(8,145,178,.08);}
    [data-theme="light"] .hist-owner-notice{color:#166534;background:rgba(22,163,74,.08);}
</style>
<div class="container-fluid py-4">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(strtolower(Auth::user()->role) !== 'owner')
        <div class="hist-staff-notice mb-4 p-3">
            <i class="bi bi-shield-lock me-2"></i>
            Showing only stock transfer requests for your branch
            (<strong>{{ auth()->user()->branchLabel() }}</strong>).
        </div>
    @else
        <div class="hist-owner-notice mb-4 p-3">
            <i class="bi bi-eye me-2"></i>
            Showing all stock transfers across all branches.
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-white">
            📜 Stock Transfer History
        </h2>
        <a href="{{ route('transfers.index') }}" class="neon-btn">
            ← Back to Transfers
        </a>
    </div>

    <div class="hist-card">
        <div class="hist-card-header">
            All Transfer Records
        </div>
        <div class="hist-card-body">
            <div class="table-responsive">
                <table class="hist-table align-middle">
                    <thead>
                        <tr>
                            <th>Date Requested</th>
                            <th>Product</th>
                            <th>From Branch</th>
                            <th>To Branch</th>
                            <th class="text-right">Qty</th>
                            <th>Status</th>
                            <th>Processed At</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($transfers as $transfer)
                        @php $status = strtolower($transfer->status ?? 'pending'); @endphp
                        <tr>
                            <td class="hist-date">
                                <div>{{ $transfer->created_at?->format('M d, Y') ?? 'N/A' }}</div>
                                <div style="font-size:0.72rem;color:var(--muted);margin-top:2px;">{{ $transfer->created_at?->format('h:i A') ?? '' }}</div>
                            </td>
                            <td class="hist-product">{{ $transfer->product->name ?? 'N/A' }}</td>
                            <td>{{ $transfer->fromBranch->name ?? $transfer->fromBranch->branch_name ?? 'N/A' }}</td>
                            <td>{{ $transfer->toBranch->name ?? $transfer->toBranch->branch_name ?? 'N/A' }}</td>
                            <td class="hist-qty">{{ $transfer->quantity }}</td>
                            <td>
                                <span style="display:inline-block;padding:5px 10px;border-radius:999px;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;
                                    @if($status === 'approved' || $status === 'received') color:var(--green);border:1px solid rgba(0,255,136,.35);background:rgba(0,255,136,.08);
                                    @elseif($status === 'rejected') color:#ff6b81;border:1px solid rgba(255,77,109,.35);background:rgba(255,77,109,.08);
                                    @else color:#ffcf5c;border:1px solid rgba(255,179,0,.35);background:rgba(255,179,0,.08);
                                    @endif">
                                    {{ ucfirst($status) }}
                                </span>
                            </td>
                            <td>
                                @if($status === 'approved' || $status === 'received')
                                    <div style="font-weight:600;color:var(--green);">{{ $transfer->approved_at?->format('M d, Y') ?? '?' }}</div>
                                    <div style="font-size:0.72rem;color:var(--muted);margin-top:2px;">{{ $transfer->approved_at?->format('h:i A') ?? 'Time not recorded' }}</div>
                                @elseif($status === 'rejected')
                                    <div style="font-weight:600;color:#ff6b81;">{{ $transfer->declined_at?->format('M d, Y') ?? '?' }}</div>
                                    <div style="font-size:0.72rem;color:var(--muted);margin-top:2px;">{{ $transfer->declined_at?->format('h:i A') ?? 'Time not recorded' }}</div>
                                @else
                                    <span style="color:var(--muted);font-size:0.8rem;">Pending review</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 hist-empty">
                                No transfer history found
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection