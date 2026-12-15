<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <meta name="theme-color" content="#0D1117" id="metaThemeColor">
    <title>A&K</title>
    <script>
        (function () {
            try {
                var t = localStorage.getItem('ak-theme');
                if (t !== 'light' && t !== 'dark') {
                    t = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
                }
                document.documentElement.setAttribute('data-theme', t);
                var meta = document.getElementById('metaThemeColor');
                if (meta) meta.setAttribute('content', t === 'light' ? '#F5F7FA' : '#0D1117');
            } catch (e) {}
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root,
[data-theme="dark"]{
    --bg:#0D1117;
    --sidebar:#0A0D12;
    --card:#161B22;
    --card2:#1C2128;
    --accent:#FF2E55;
    --accent2:#DC143C;
    --red:#FF2E55;
    --crimson:#FF2E55;
    --green:#00E676;
    --cyan:#00E5FF;
    --yellow:#FFC107;
    --purple:#D500F9;
    --magenta:#FF007F;
    --text:#F9FAFB;
    --muted:#9CA3AF;
    --border:rgba(255,46,85,0.12);
    --border2:rgba(255,255,255,0.08);
    --surface:#0f172a;
    --surface-2:#1e293b;
    --surface-3:#334155;
    --surface-hover:#334155;
    --input-bg:#1E293B;
    --input-border:#475569;
    --input-text:#FFFFFF;
    --input-placeholder:#94A3B8;
    --input-readonly-bg:rgba(30,41,59,.6);
    --input-readonly-text:#94A3B8;
    --input-readonly-border:#334155;
    --btn-secondary-bg:#475569;
    --btn-secondary-border:#576574;
    --btn-secondary-hover:#576574;
    --nav-text:#9CA3AF;
    --nav-hover-bg:rgba(0,230,118,.08);
    --scrollbar-thumb:rgba(255,46,85,.15);
    --shadow-color:rgba(0,0,0,.35);
}
[data-theme="light"]{
    --bg:#F3F6FB;
    --sidebar:#FFFFFF;
    --card:#FFFFFF;
    --card2:#F8FAFC;
    --accent:#E11D48;
    --accent2:#BE123C;
    --red:#E11D48;
    --crimson:#E11D48;
    --green:#059669;
    --cyan:#0891B2;
    --yellow:#D97706;
    --purple:#9333EA;
    --magenta:#DB2777;
    --text:#111827;
    --muted:#6B7280;
    --border:rgba(225,29,72,0.14);
    --border2:rgba(15,23,42,0.10);
    --surface:#FFFFFF;
    --surface-2:#F1F5F9;
    --surface-3:#E2E8F0;
    --surface-hover:#E8EEF6;
    --input-bg:#FFFFFF;
    --input-border:#CBD5E1;
    --input-text:#111827;
    --input-placeholder:#94A3B8;
    --input-readonly-bg:#F1F5F9;
    --input-readonly-text:#64748B;
    --input-readonly-border:#CBD5E1;
    --btn-secondary-bg:#E2E8F0;
    --btn-secondary-border:#CBD5E1;
    --btn-secondary-hover:#CBD5E1;
    --nav-text:#4B5563;
    --nav-hover-bg:rgba(5,150,105,.08);
    --scrollbar-thumb:rgba(225,29,72,.18);
    --shadow-color:rgba(15,23,42,.10);
}
*{box-sizing:border-box}
.theme-switching, .theme-switching *, .theme-switching *::before, .theme-switching *::after{transition:none !important;}
body{
    background:var(--bg);
    color:var(--text);
    min-height:100vh;
    font-family:'Inter',system-ui,-apple-system,sans-serif;
    margin:0;
    display:flex;
    -webkit-font-smoothing:antialiased;
}

.sidebar{
    width:240px;
    height:100vh;
    background:var(--sidebar);
    border-right:1px solid var(--border2);
    position:fixed;
    left:0;top:0;
    z-index:1000;
    display:flex;
    flex-direction:column;
    overflow:hidden;
}
.sidebar-scroll{flex:1;overflow-y:auto;padding:20px 0;scrollbar-width:thin;scrollbar-color:var(--scrollbar-thumb) transparent}
.sidebar-scroll::-webkit-scrollbar{width:3px}
.sidebar-scroll::-webkit-scrollbar-thumb{background:var(--scrollbar-thumb);border-radius:3px}

.sidebar-brand{padding:0 18px;margin-bottom:6px;display:flex;align-items:center;gap:10px}
.sidebar-brand svg{width:34px;height:34px;flex-shrink:0}
.sidebar-brand-text{display:flex;flex-direction:column}
.sidebar-brand-name{font-size:1.05rem;font-weight:800;color:var(--green);letter-spacing:1px;line-height:1.1;text-shadow:0 0 14px rgba(0,230,118,.35)}
.sidebar-brand-sub{font-size:0.52rem;color:var(--muted);text-transform:uppercase;letter-spacing:1.5px;font-weight:600;margin-top:1px}

.sidebar-branch{
    display:inline-flex;align-items:center;gap:5px;
    font-size:0.58rem;color:var(--cyan);font-weight:700;text-transform:uppercase;letter-spacing:1.2px;
    padding:4px 10px;margin:4px 18px 12px;
    border:1px solid rgba(0,229,255,.3);border-radius:999px;
    background:rgba(0,229,255,.06);
    box-shadow:0 0 10px rgba(0,229,255,.1);
}
.sidebar-branch i{font-size:0.65rem}

.sidebar-nav{padding:0 10px}
.nav-section{font-size:0.56rem;text-transform:uppercase;letter-spacing:1.5px;color:var(--muted);font-weight:700;padding:10px 10px 5px;margin-top:2px}
.nav-link{
    display:flex;align-items:center;gap:10px;
    padding:9px 12px;margin:1px 0;border-radius:8px;
    color:var(--nav-text);text-decoration:none;font-size:0.82rem;font-weight:500;transition:all .15s ease;
}
.nav-link i{width:18px;text-align:center;font-size:0.92rem;flex-shrink:0}
.nav-link:hover{color:var(--text);background:var(--nav-hover-bg)}
.nav-link.active{
    background:linear-gradient(135deg,#059669,#047857);
    color:#fff;font-weight:600;
    border-radius:999px;
    box-shadow:0 2px 20px rgba(0,230,118,.35),0 0 40px rgba(0,230,118,.12);
}
.nav-badge{
    margin-left:auto;font-size:0.56rem;font-weight:700;padding:1px 6px;border-radius:999px;min-width:18px;text-align:center;line-height:1.4;
}
.nav-badge.red{background:var(--accent);color:#fff}
.nav-badge.yellow{background:var(--yellow);color:#000}

.sidebar-footer{padding:14px 18px;border-top:1px solid var(--border2)}
.btn-logout{
    width:100%;padding:8px 0;
    background:transparent;border:1.5px solid var(--accent);border-radius:8px;
    color:var(--accent);font-size:0.78rem;font-weight:600;cursor:pointer;transition:.15s;
    font-family:inherit;
}
.btn-logout:hover{background:var(--accent);color:#fff;box-shadow:0 0 16px rgba(255,46,85,.35)}

.content-wrapper{
    margin-left:240px;
    padding:20px 24px;
    width:calc(100% - 240px);
    min-height:100vh;
    overflow-x:hidden;
}

.table{color:var(--text);--bs-table-color:var(--text);--bs-table-bg:transparent;--bs-table-border-color:var(--border2);--bs-table-striped-color:var(--text);--bs-table-striped-bg:rgba(127,127,127,.04);--bs-table-hover-color:var(--text);--bs-table-hover-bg:rgba(127,127,127,.06)}
.table thead th{color:var(--muted);font-size:0.72rem;text-transform:uppercase;letter-spacing:0.06em;border-color:var(--border2);background:transparent}
.table td,.table th{border-color:var(--border2);background-color:transparent;color:var(--text)}
.form-control,.form-select{background:var(--input-bg);color:var(--input-text);border:1px solid var(--input-border)}
.form-control:focus,.form-select:focus{background:var(--input-bg);color:var(--input-text);border-color:var(--green);box-shadow:0 0 0 3px rgba(0,230,118,.15)}
.form-control::placeholder{color:var(--input-placeholder)}
.form-control:read-only,.form-control[disabled]{background:var(--input-readonly-bg);color:var(--input-readonly-text);border-color:var(--input-readonly-border)}
.form-select option{background:var(--input-bg);color:var(--input-text)}
.form-label, label{color:var(--text)}
.btn{border-radius:8px;font-weight:600;font-size:0.82rem}
.btn-primary{background:#059669;border:none;color:#fff}
.btn-primary:hover{background:#047857}
.btn-secondary{background:var(--btn-secondary-bg);border:1px solid var(--btn-secondary-border);color:var(--text)}
.btn-secondary:hover{background:var(--btn-secondary-hover);color:var(--text)}
.neon-btn{background:transparent;color:var(--green)!important;border:1px solid var(--green);border-radius:8px;padding:7px 16px;font-weight:600;text-decoration:none;transition:.2s;display:inline-flex;align-items:center;gap:6px;font-size:0.8rem}
.neon-btn:hover{background:var(--green);color:#000!important;box-shadow:0 0 16px rgba(0,230,118,.35)}

.theme-toggle-btn,.notif-btn{
    border:1px solid var(--border2);
    background:var(--card);
    color:var(--text);
    width:38px;height:38px;
    border-radius:10px;
    display:inline-flex;align-items:center;justify-content:center;
    cursor:pointer;
    transition:all .15s ease;
    position:relative;
}
.theme-toggle-btn:hover,.notif-btn:hover{border-color:var(--green);color:var(--green);box-shadow:0 0 0 3px rgba(0,230,118,.08)}
.notif-dropdown-menu{
    background:var(--surface)!important;
    color:var(--text)!important;
    border:1px solid var(--border2)!important;
    min-width:340px;
    box-shadow:0 10px 30px var(--shadow-color);
}
.notif-dropdown-menu .dropdown-divider{border-color:var(--border2)!important;margin:4px 0}
.notif-item{
    display:flex;align-items:flex-start;gap:12px;padding:10px 12px;margin-bottom:8px;border-radius:8px;
    background:var(--surface-2);border:1px solid var(--border2);text-decoration:none;
}
.notif-item:hover{background:var(--surface-hover)}
.notif-title{font-size:13px;font-weight:600;color:var(--text);line-height:1.2}
.notif-message{font-size:11px;color:var(--muted);margin-top:2px;white-space:normal}
.notif-time{font-size:10px;color:var(--muted);margin-top:3px;opacity:.85}
.notif-empty{padding:12px;color:var(--muted);text-align:center;font-size:13px}
.notif-footer{position:sticky;bottom:0;border-top:1px solid var(--border2);background:var(--surface);padding:6px 8px}
.notif-clear-btn{display:block;width:100%;background:transparent;border:0;border-radius:6px;padding:6px 8px;cursor:pointer;font-size:0.8rem;font-weight:500;color:var(--muted);transition:color .15s ease,background-color .15s ease}
.notif-clear-btn:hover{color:#fb7185;background:rgba(251,113,133,0.08)}
.notif-mark-btn{background:none;border:0;padding:0;cursor:pointer;font-size:0.8rem;color:var(--muted)}

/* Bootstrap/theme compatibility */
.dropdown-menu{background:var(--surface);color:var(--text);border:1px solid var(--border2)}
.dropdown-item{color:var(--text)}
.dropdown-item:hover,.dropdown-item:focus{background:var(--surface-2);color:var(--text)}
.dropdown-header{color:var(--muted)}
.card{background:var(--card);color:var(--text);border-color:var(--border2)}
.modal-content{background:var(--card);color:var(--text);border-color:var(--border2)}
.modal-header,.modal-footer{border-color:var(--border2)}
.list-group-item{background:var(--card);color:var(--text);border-color:var(--border2)}
.bg-white{background-color:var(--card)!important}
.text-dark{color:var(--text)!important}
.pagination{margin-bottom:0}
.pagination .page-link{background:var(--card);color:var(--text);border-color:var(--border2)}
.pagination .page-link:hover{background:var(--surface-2);color:var(--text);border-color:var(--border2)}
.pagination .page-item.active .page-link{background:#059669;border-color:#059669;color:#fff}
.pagination .page-item.disabled .page-link{background:var(--card);color:var(--muted);border-color:var(--border2)}

/* Light-mode overrides for legacy hardcoded dark UI */
[data-theme="light"] .table-dark{
  --bs-table-color:#111827;
  --bs-table-bg:#ffffff;
  --bs-table-border-color:#e5e7eb;
  --bs-table-striped-bg:#f8fafc;
  --bs-table-striped-color:#111827;
  --bs-table-hover-bg:#f3f4f6;
  --bs-table-hover-color:#111827;
  color:#111827;
}
[data-theme="light"] .table-dark th,
[data-theme="light"] .table-dark td{color:#111827;border-color:#e5e7eb;}
[data-theme="light"] .btn-close-white{filter:invert(1) grayscale(100%) brightness(0.3);}
[data-theme="light"] .bg-dark{background-color:var(--surface-2)!important;color:var(--text)!important;}
[data-theme="light"] .text-light{color:var(--text)!important;}
/* common hardcoded dark inline backgrounds */
[data-theme="light"] [style*="background:#0D1117"],
[data-theme="light"] [style*="background: #0D1117"],
[data-theme="light"] [style*="background:#0f172a"],
[data-theme="light"] [style*="background: #0f172a"],
[data-theme="light"] [style*="background:#111827"],
[data-theme="light"] [style*="background: #111827"],
[data-theme="light"] [style*="background:#1e293b"],
[data-theme="light"] [style*="background: #1e293b"],
[data-theme="light"] [style*="background:#1E293B"],
[data-theme="light"] [style*="background: #1E293B"],
[data-theme="light"] [style*="background:#131B26"],
[data-theme="light"] [style*="background: #131B26"],
[data-theme="light"] [style*="background:#0F172A"],
[data-theme="light"] [style*="background: #0F172A"]{background-color:var(--card)!important;color:var(--text)!important;border-color:var(--border2)!important;}
[data-theme="light"] [style*="background: rgba(30, 41, 59"],
[data-theme="light"] [style*="background: rgba(15, 23, 42"],
[data-theme="light"] [style*="background:rgba(30,41,59"],
[data-theme="light"] [style*="background:rgba(15,23,42"]{background-color:var(--card)!important;color:var(--text)!important;border-color:var(--border2)!important;}
[data-theme="light"] [style*="border: 1px solid #1E293B"],
[data-theme="light"] [style*="border:1px solid #1E293B"]{border-color:var(--border2)!important;}
/* inputs/selects with hardcoded dark bg inside themed pages */
[data-theme="light"] select option{background:#fff;color:#111827;}
[data-theme="light"] input[type="date"]::-webkit-calendar-picker-indicator{filter:none;}

@media print{
    .sidebar,.no-print{display:none!important}
    .content-wrapper{margin-left:0!important;width:100%!important;padding:10px!important}
    body{background:#fff!important;color:#000!important}
}
</style>
</head>
<body>
@auth
<aside class="sidebar">
    <div class="sidebar-scroll">
        <div class="sidebar-brand">
            <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="18" cy="18" r="11" stroke="#00E676" stroke-width="2"/>
                <circle cx="18" cy="18" r="3.5" stroke="#00E676" stroke-width="2"/>
                <path d="M18 5V9M18 27V31M5 18H9M27 18H31" stroke="#00E676" stroke-width="1.8" stroke-linecap="round"/>
                <circle cx="18" cy="18" r="1.5" fill="#00E676"/>
                <path d="M30 26l10 10" stroke="#00E676" stroke-width="2" stroke-linecap="round"/>
                <path d="M28 24c-3.2-.2-6 .9-6 4.1s2.8 4.3 6 4.1c3.2.2 6-.9 6-4.1 0-2.3-1.4-3.4-3.2-3.8z" stroke="#00E676" stroke-width="1.6" fill="none"/>
            </svg>
            <div class="sidebar-brand-text">
                <span class="sidebar-brand-name">A&K PARTS</span>
                <span class="sidebar-brand-sub">Motorcycle Parts</span>
            </div>
        </div>

        <div class="sidebar-branch"><i class="bi bi-building"></i> {{ auth()->user()->branchLabel() }}</div>

        <div class="sidebar-nav">
            <div class="nav-section">Main</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="{{ route('inventory.index') }}" class="nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i> Inventory
            </a>
            <a href="{{ route('pos.index') }}" class="nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
                <i class="bi bi-terminal"></i> POS
            </a>
            <a href="{{ route('transfers.index') }}" class="nav-link {{ request()->routeIs('transfers.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-left-right"></i> Stock Transfers
            </a>

            <div class="nav-section">Analytics</div>
            @if(Auth::user()->role === 'owner')
            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i> Reports
            </a>
            @endif
            <a href="{{ route('reports.transaction-history') }}" class="nav-link {{ request()->routeIs('reports.transaction-history') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-text"></i> Transaction History
            </a>

            <div class="nav-section">Management</div>
            <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <i class="bi bi-gear"></i> Products
            </a>
            @if(Auth::user()->role === 'owner')
            <a href="{{ route('monitor.index') }}" class="nav-link {{ request()->routeIs('monitor.*') ? 'active' : '' }}">
                <i class="bi bi-activity"></i> Live Monitor
            </a>
            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Users
            </a>
            <a href="{{ route('branches.index') }}" class="nav-link {{ request()->routeIs('branches.*') ? 'active' : '' }}">
                <i class="bi bi-diagram-3"></i> Branches
            </a>
            @endif

            <div class="nav-section">Account</div>
            <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-circle"></i> Profile
            </a>
        </div>
    </div>

    <div class="sidebar-footer">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn-logout"><i class="bi bi-box-arrow-left me-1"></i> Logout</button>
        </form>
    </div>
</aside>
@endauth

<div class="content-wrapper">
    @auth
        <div class="top-header" style="display:flex;justify-content:flex-end;align-items:center;gap:10px;margin-bottom:16px;">
            <button type="button" class="theme-toggle-btn" id="themeToggleBtn" title="Switch theme" aria-label="Switch theme">
                <i class="bi bi-moon-stars-fill" id="themeToggleIcon"></i>
            </button>
            <div class="dropdown">
                @php
                    $notifPalette = [
                        'transfer'  => ['bg' => 'rgba(16,185,129,0.15)', 'fg' => '#10b981', 'ring' => 'rgba(16,185,129,0.28)'],
                        'completed' => ['bg' => 'rgba(14,165,233,0.12)', 'fg' => '#0ea5e9', 'ring' => 'rgba(14,165,233,0.25)'],
                        'low'       => ['bg' => 'rgba(245,158,11,0.15)', 'fg' => '#d97706', 'ring' => 'rgba(245,158,11,0.28)'],
                        'out'       => ['bg' => 'rgba(239,68,68,0.15)',  'fg' => '#ef4444', 'ring' => 'rgba(239,68,68,0.28)'],
                    ];
                @endphp
                <button class="notif-btn position-relative" id="notifDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    @if(($notifUnread ?? 0) > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background:#dc2626;">{{ $notifUnread > 99 ? '99+' : $notifUnread }}</span>
                    @endif
                </button>
                <ul class="dropdown-menu dropdown-menu-end notif-dropdown-menu" aria-labelledby="notifDropdownBtn">
                    <li class="dropdown-header d-flex justify-content-between align-items-center px-3">
                        <span style="color:var(--text);">Notifications</span>
                        @if(!empty($notifications))
                            <form method="POST" action="{{ route('notifications.read') }}" id="notifMarkForm" style="margin:0;">
                                @csrf
                                <button type="submit" class="notif-mark-btn">Mark all as read</button>
                            </form>
                        @endif
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <div class="notif-list" style="max-height:340px;overflow-y:auto;scrollbar-width:thin;scrollbar-color:var(--surface-3) transparent;padding:4px 8px;">
                    @forelse(($notifications ?? []) as $n)
                        @php $p = $notifPalette[$n['type']] ?? $notifPalette['completed']; @endphp
                        <a href="{{ $n['url'] }}" class="notif-item">
                            <div style="width:32px;height:32px;border-radius:50%;background-color:{{ $p['bg'] }};color:{{ $p['fg'] }};border:1px solid {{ $p['ring'] }};display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:15px;">
                                <i class="bi {{ $n['icon'] }}"></i>
                            </div>
                            <div style="display:flex;flex-direction:column;min-width:0;">
                                <span class="notif-title">{{ $n['title'] }}</span>
                                <span class="notif-message">{{ $n['message'] }}</span>
                                @if(!empty($n['time']))
                                    <span class="notif-time">{{ $n['time']->diffForHumans() }}</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <div class="notif-empty">No notifications</div>
                    @endforelse
                    </div>
                    @if(!empty($notifications))
                        <li id="notifFooter" class="notif-footer">
                            <form method="POST" action="{{ route('notifications.clear') }}" id="notifClearForm" style="margin:0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" id="notifClearBtn" class="notif-clear-btn">
                                    <i class="bi bi-trash3 me-1"></i> Clear all
                                </button>
                            </form>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    @endauth
    @yield('content')
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

@if(Auth::check() && Auth::user()->role !== 'owner')
<script>
(function(){
    const POLL_INTERVAL = 8000;
    const url = '{{ route("api.branch-status") }}';
    let kicked = false;

    function checkBranch(){
        if(kicked) return;
        fetch(url, {
            headers: {'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},
            credentials:'same-origin'
        })
        .then(r => {
            if(r.status === 403 || r.status === 419){
                doKick(); return null;
            }
            return r.json();
        })
        .then(data => {
            if(data && data.active === false) doKick();
        })
        .catch(() => {});
    }

    function doKick(){
        if(kicked) return;
        kicked = true;
        // Force POST logout to destroy any session server-side.
        // The active-branch middleware intercepts this request and bounces
        // the user to /login with the "disabled by owner" notice.
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("logout") }}';
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = '_token';
        csrf.value = '{{ csrf_token() }}';
        form.appendChild(csrf);
        document.body.appendChild(form);
        form.submit();
    }

    setInterval(checkBranch, POLL_INTERVAL);
})();
</script>
@endif

@auth
<script>
(function () {
    'use strict';
    var btn = document.getElementById('themeToggleBtn');
    var icon = document.getElementById('themeToggleIcon');
    var meta = document.getElementById('metaThemeColor');

    function applyTheme(theme, persist) {
        var root = document.documentElement;
        root.classList.add('theme-switching');
        root.setAttribute('data-theme', theme);
        if (icon) icon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
        if (btn) btn.setAttribute('title', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
        if (meta) meta.setAttribute('content', theme === 'dark' ? '#0D1117' : '#F5F7FA');
        if (persist) {
            try { localStorage.setItem('ak-theme', theme); } catch (e) {}
        }
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                root.classList.remove('theme-switching');
            });
        });
    }

    applyTheme(document.documentElement.getAttribute('data-theme') || 'dark', false);

    if (btn) {
        btn.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-theme') || 'dark';
            applyTheme(current === 'dark' ? 'light' : 'dark', true);
        });
    }
})();
</script>
<script>
(function () {
    'use strict';

    var form = document.getElementById('notifClearForm');
    if (!form) return;

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var btn = document.getElementById('notifClearBtn');

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!window.confirm('Clear all notifications? This cannot be undone.')) {
            return;
        }

        if (btn) btn.disabled = true;

        fetch(form.action, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        }).then(function (response) {
            if (!response.ok) throw new Error('Clear all failed');
            return response.json();
        }).then(function () {
            // Empty the list in place so the dropdown stays open and the user
            // immediately sees the clean "No notifications" state.
            var menu = form.closest('.dropdown-menu');
            var list = menu ? menu.querySelector('.notif-list') : null;
            if (list) {
                list.innerHTML = '<div class="notif-empty">No notifications</div>';
            }

            // Reset the navbar badge and retire both bulk actions.
            var badge = document.querySelector('#notifDropdownBtn .badge');
            if (badge) badge.remove();

            var markForm = document.getElementById('notifMarkForm');
            if (markForm) markForm.remove();

            var footer = document.getElementById('notifFooter');
            if (footer) footer.remove();
        }).catch(function () {
            if (btn) btn.disabled = false;
            window.alert('Could not clear notifications. Please try again.');
        });
    });
})();
</script>
@endauth

@yield('scripts')
</body>
</html>
