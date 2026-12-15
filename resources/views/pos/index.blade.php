@extends('layouts.app')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="pos-page">

    <!-- Subtle blue/purple atmospheric blooms -->
    <div class="pos-bloom pos-bloom-1" aria-hidden="true"></div>
    <div class="pos-bloom pos-bloom-2" aria-hidden="true"></div>

    <!-- Page Header -->
    <div class="pos-header">
        <h2 class="fw-bold mb-1">
            <i class="bi bi-cash-register me-2" style="color:var(--green);"></i>POS Transaction Desk
        </h2>
        <p class="mb-0" style="font-size:0.9rem;color:var(--text);">
            <span style="color:var(--muted);">Cashier:</span> <span style="color:var(--accent);font-weight:700;">{{ \App\Support\DesignatedCashier::forBranchName(auth()->user()->branchDisplayName()) ?? auth()->user()->name }}</span>
            <span style="color:var(--muted);">&nbsp;|&nbsp;</span>
            <span style="color:var(--muted);">Branch:</span> <span style="color:var(--accent);font-weight:700;">{{ auth()->user()->branchDisplayName() }}</span>
        </p>
    </div>

    <!-- ============ THREE COLUMN COMMAND CENTER ============ -->
    <div class="pos-grid">

        <!-- COLUMN 1 :: PRODUCT FEED -->
        <section class="pos-panel pos-feed">
            <div class="pos-panel-head feed-head">
                <span class="head-icon"><i class="bi bi-search"></i></span>
                <h3>Search &amp; Select Products</h3>
            </div>

            <div class="pos-search-wrap">
                <i class="bi bi-search search-glyph"></i>
                <input type="text" id="pos-search" placeholder="Search by item name, SKU, serial, brand, or description..." autocomplete="off">
            </div>

            <div class="pos-filter">
                <select id="pos-category" class="neo-select">
                    <option value="all">All Categories</option>
                </select>
            </div>

            <div id="product-list" class="pos-product-list"></div>
        </section>

        <!-- RIGHT STACK :: CUSTOMER CART (top) + TRANSACTION CONSOLE (below) -->
        <div class="pos-stack">

        <!-- CUSTOMER CART -->
        <section class="pos-panel pos-cart-panel">
            <div class="pos-panel-head cart-head">
                <span class="head-icon"><i class="bi bi-cart3"></i></span>
                <h3>Customer Cart</h3>
                <span id="cart-count" class="cart-count">0</span>
            </div>

            <div class="cart-table-head">
                <span>Item / SKU</span>
                <span class="text-center">Qty</span>
                <span class="text-end">Price</span>
                <span class="text-end">Subtotal</span>
                <span></span>
            </div>

            <div id="cart-items" class="cart-items"></div>
        </section>

        <!-- TRANSACTION CONSOLE (directly below the cart) -->
        <section class="pos-panel pos-console">
            <div class="pos-panel-head console-head">
                <span class="head-icon"><i class="bi bi-credit-card-2-front"></i></span>
                <h3>Transaction Console</h3>
            </div>

            <div class="console-body">

                <!-- Totals Panel -->
                <div class="totals-panel">
                    <div class="t-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">₱0.00</span>
                    </div>
                    <div class="t-row t-grand">
                        <span>GRAND TOTAL:</span>
                        <span id="cart-total">₱0.00</span>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="console-field">
                    <label>Payment Method</label>
                    <div id="payment-method" class="payment-pill" aria-label="Payment method: Cash">
                        <i class="bi bi-cash-stack"></i>
                        <span>Cash</span>
                    </div>
                </div>

                <!-- Actions -->
                <button id="checkout-btn" class="console-btn btn-green">
                    <i class="bi bi-check2-circle"></i> Finalize Order
                </button>
                <button id="clear-cart" class="console-btn btn-red">
                    <i class="bi bi-x-circle"></i> Void Cart
                </button>

            </div>
        </section>

        </div><!-- /.pos-stack -->

    </div>
</div>

<!-- ============ RECEIPT MODAL (in-page, no redirect / no new tab) ============ -->
<div id="receipt-modal" class="receipt-modal" aria-hidden="true">
    <div class="receipt-modal-backdrop" data-receipt-close></div>
    <div class="receipt-modal-panel" role="dialog" aria-modal="true" aria-label="Purchase receipt">
        <div class="receipt-modal-bar">
            <span class="rm-title"><i class="bi bi-receipt-cutoff"></i> Sale Receipt</span>
            <div class="rm-actions">
                <button type="button" id="receipt-new-sale" class="rm-btn rm-new">
                    <i class="bi bi-arrow-clockwise"></i> New Sale
                </button>
                <button type="button" id="receipt-print" class="rm-btn rm-print">
                    <i class="bi bi-printer"></i> Print Receipt
                </button>
            </div>
        </div>
        <div id="receipt-modal-body" class="receipt-modal-body"></div>
    </div>
</div>

<style>
    .pos-page{
        position:relative;
        min-height:calc(100vh - 60px);
    }
    .pos-bloom{
        position:fixed;
        border-radius:50%;
        filter:blur(90px);
        pointer-events:none;
        z-index:0;
        opacity:.5;
    }
    .pos-bloom-1{ width:430px; height:430px; left:-150px; bottom:-130px; background:radial-gradient(circle, rgba(59,130,246,.30), transparent 70%); }
    .pos-bloom-2{ width:390px; height:390px; right:-130px; top:-110px; background:radial-gradient(circle, rgba(157,78,221,.30), transparent 70%); }

    .pos-header{
        position:relative;
        z-index:1;
        margin-bottom:22px;
        padding-bottom:14px;
        border-bottom:1px solid rgba(239,68,68,.18);
    }

    /* ---------- GRID ---------- */
    .pos-grid{
        position:relative;
        z-index:1;
        display:grid;
        grid-template-columns:minmax(340px,1.15fr) minmax(360px,1fr);
        gap:28px;
        align-items:start;
    }
    .pos-stack{
        display:flex;
        flex-direction:column;
        gap:20px;
        min-width:0;
    }
    @media (max-width:1200px){
        .pos-grid{ grid-template-columns:1fr; }
        .pos-feed{ height:auto; }
        .pos-feed .pos-product-list{ max-height:380px; }
    }

    /* ---------- PANELS ---------- */
    .pos-panel{
        display:flex;
        flex-direction:column;
        background:linear-gradient(160deg,#171a20,#0e1013);
        border-radius:22px;
        border:1px solid rgba(0,242,254,.16);
        box-shadow:14px 14px 30px rgba(0,0,0,.55), -8px -8px 22px rgba(255,255,255,.025), inset 0 1px 0 rgba(255,255,255,.05);
        overflow:hidden;
    }
    .pos-panel-head{
        display:flex;
        align-items:center;
        gap:12px;
        padding:18px 20px 14px;
        border-bottom:1px solid rgba(255,255,255,.06);
    }
    .pos-panel-head h3{
        margin:0;
        font-size:1rem;
        font-weight:800;
        letter-spacing:1px;
        text-transform:uppercase;
        color:var(--text);
    }
    .head-icon{
        width:38px;
        height:38px;
        border-radius:12px;
        display:flex;
        align-items:center;
        justify-content:center;
        font-size:1.05rem;
        transition:box-shadow .2s ease, transform .2s ease;
    }
    .head-icon:hover{
        transform:scale(1.08);
    }

    /* Feed = cyan, Cart = red, Console = green */
    .pos-feed      { border-color:rgba(0,242,254,.22); height:calc(100vh - 150px); }
    .pos-cart-panel{ border-color:rgba(239,68,68,.32); }
    .pos-console   { border-color:rgba(57,255,20,.24); }
    .feed-head .head-icon    { background:rgba(0,242,254,.13);  color:#00f2fe; }
    .feed-head .head-icon:hover    { box-shadow:0 0 14px rgba(0,242,254,.8), 0 0 30px rgba(0,242,254,.25); }
    .cart-head .head-icon    { background:rgba(239,68,68,.14); color:#ef4444; }
    .cart-head .head-icon:hover    { box-shadow:0 0 14px rgba(239,68,68,.8), 0 0 30px rgba(239,68,68,.25); }
    .console-head .head-icon { background:rgba(57,255,20,.13); color:#39ff14; }
    .console-head .head-icon:hover { box-shadow:0 0 14px rgba(57,255,20,.8), 0 0 30px rgba(57,255,20,.25); }

    .cart-count{
        margin-left:auto;
        background:linear-gradient(135deg,#ef4444,#b91c1c);
        color:var(--text);
        font-size:.72rem;
        font-weight:800;
        padding:3px 10px;
        border-radius:999px;
        box-shadow:0 0 12px rgba(239,68,68,.5);
    }

    /* ---------- FEED ---------- */
    .pos-search-wrap{
        position:relative;
        padding:16px 18px 6px;
    }
    .search-glyph{
        position:absolute;
        left:34px;
        top:31px;
        color:#00f2fe;
        font-size:1.05rem;
        z-index:2;
        filter:drop-shadow(0 0 8px rgba(0,242,254,.7));
    }
    #pos-search{
        width:100%;
        background:#0b0d10;
        color:var(--text);
        border:1px solid rgba(0,242,254,.25);
        border-radius:14px;
        padding:13px 14px 13px 42px;
        font-size:.95rem;
        outline:none;
        transition:border-color .2s ease, box-shadow .2s ease;
    }
    #pos-search::placeholder{ color:#9CA3AF; opacity:1; }
    #pos-search:focus{
        border-color:#00f2fe;
        box-shadow:0 0 0 3px rgba(0,242,254,.15), 0 0 18px rgba(0,242,254,.25);
    }
    .pos-filter{ padding:8px 18px 10px; }
    .neo-select{
        width:100%;
        background:#0b0d10;
        color:#dfe6f0;
        border:1px solid rgba(255,255,255,.12);
        border-radius:12px;
        padding:9px 12px;
        font-size:.85rem;
        outline:none;
        transition:border-color .2s ease, box-shadow .2s ease;
    }
    .neo-select:focus{
        border-color:rgba(0,242,254,.5);
        box-shadow:0 0 0 3px rgba(0,242,254,.12);
    }
    .neo-select option{
        background:var(--surface);
        color:#f8fafc;
    }
    .payment-pill{
        display:flex;
        align-items:center;
        gap:9px;
        width:100%;
        background:#0b0d10;
        color:#dfe6f0;
        border:1px solid rgba(255,255,255,.12);
        border-radius:12px;
        padding:9px 12px;
        font-size:.85rem;
        pointer-events:none;
        user-select:none;
    }
    .payment-pill i{ color:#00f2fe; font-size:.95rem; }

    .pos-product-list{
        flex:1;
        overflow-y:auto;
        padding:6px 14px 18px;
        display:flex;
        flex-direction:column;
        gap:10px;
        min-height:0;
    }
    .product-row{
        display:flex;
        align-items:center;
        gap:12px;
        padding:12px;
        background:rgba(255,255,255,.02);
        border:1px solid rgba(255,255,255,.07);
        border-radius:16px;
        transition:transform .18s ease, border-color .18s ease, background .18s ease, box-shadow .18s ease;
    }
    .product-row:hover{
        background:rgba(0,242,254,.05);
        border-color:rgba(0,242,254,.35);
        transform:translateY(-1px);
        box-shadow:0 8px 20px rgba(0,0,0,.35);
    }
    .thumb{
        width:52px;
        height:52px;
        flex-shrink:0;
        border-radius:13px;
        display:flex;
        align-items:center;
        justify-content:center;
        font-weight:900;
        font-size:1.3rem;
        color:var(--text);
        box-shadow:inset 0 -8px 16px rgba(0,0,0,.25), 0 4px 10px rgba(0,0,0,.3);
    }
    .p-info{ flex:1; min-width:0; }
    .p-name{
        font-weight:700;
        color:var(--text);
        font-size:.92rem;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }
    .p-sku{ font-size:.72rem; color:#8b98a8; letter-spacing:.4px; }
    .p-meta{ font-size:.72rem; color:#5f6d7d; }
    .p-right{ text-align:right; flex-shrink:0; }
    .p-price{
        font-weight:800;
        color:#39ff14;
        text-shadow:0 0 12px rgba(57,255,20,.35);
        margin-bottom:6px;
        white-space:nowrap;
    }
    .add-btn{
        width:34px;
        height:34px;
        border-radius:11px;
        border:none;
        background:linear-gradient(135deg,#22c55e,#15803d);
        color:var(--text);
        font-size:1.25rem;
        font-weight:900;
        line-height:1;
        cursor:pointer;
        transition:transform .18s ease, box-shadow .18s ease;
        box-shadow:0 4px 12px rgba(34,197,94,.4);
    }
    .add-btn:hover{
        transform:scale(1.12);
        box-shadow:0 6px 18px rgba(34,197,94,.6);
    }
    .add-btn.pulse{ animation:pulse .5s ease; }
    @keyframes pulse{
        0%{ transform:scale(1); }
        40%{ transform:scale(1.25); }
        100%{ transform:scale(1); }
    }

    .feed-empty{
        text-align:center;
        color:#5f6d7d;
        padding:44px 0;
    }

    /* ---------- CART ---------- */
    .cart-table-head{
        display:grid;
        grid-template-columns:1fr 104px 74px 92px 30px;
        gap:6px;
        padding:10px 16px;
        font-size:.68rem;
        letter-spacing:1px;
        text-transform:uppercase;
        color:#8b98a8;
        border-bottom:1px solid rgba(239,68,68,.15);
    }
    .cart-items{
        flex:1 1 auto;
        overflow-y:auto;
        padding:8px 12px 14px;
        min-height:0;
        max-height:300px;
    }
    .cart-row{
        display:grid;
        grid-template-columns:1fr 104px 74px 92px 30px;
        gap:6px;
        align-items:center;
        padding:12px 8px;
        border-bottom:1px solid rgba(255,255,255,.06);
    }
    .cart-row:last-child{ border-bottom:none; }
    .c-item{ min-width:0; }
    .c-name{
        font-weight:700;
        font-size:.9rem;
        color:var(--text);
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }
    .c-sku{ font-size:.7rem; color:#8b98a8; }
    .c-qty{ display:flex; align-items:center; justify-content:center; gap:4px; }
    .q-btn{
        width:24px;
        height:24px;
        border-radius:8px;
        border:1px solid rgba(0,242,254,.35);
        background:rgba(0,242,254,.08);
        color:#00f2fe;
        font-weight:900;
        line-height:1;
        cursor:pointer;
        transition:background .15s ease, transform .15s ease;
    }
    .q-btn:hover{ background:rgba(0,242,254,.25); transform:scale(1.1); }
    .q-input{
        width:42px;
        height:24px;
        padding:0 2px;
        text-align:center;
        font-weight:700;
        color:var(--text);
        font-size:.85rem;
        background:rgba(0,242,254,.06);
        border:1px solid rgba(0,242,254,.25);
        border-radius:7px;
        outline:none;
        -moz-appearance:textfield;
    }
    .q-input:focus{
        border-color:rgba(0,242,254,.7);
        box-shadow:0 0 0 2px rgba(0,242,254,.15);
    }
    .q-input::-webkit-outer-spin-button,
    .q-input::-webkit-inner-spin-button{ -webkit-appearance:none; margin:0; }
    .c-price{ text-align:right; font-size:.82rem; color:#aab6c4; white-space:nowrap; }
    .c-sub{ text-align:right; font-weight:800; color:var(--text); font-size:.85rem; white-space:nowrap; }
    .c-x{
        width:26px;
        height:26px;
        border-radius:9px;
        border:none;
        background:rgba(239,68,68,.12);
        color:#ef4444;
        display:flex;
        align-items:center;
        justify-content:center;
        cursor:pointer;
        transition:background .15s ease, transform .15s ease;
    }
    .c-x:hover{ background:rgba(239,68,68,.32); transform:scale(1.1); }
    .cart-empty{
        text-align:center;
        color:#5f6d7d;
        padding:46px 0;
    }

    /* ---------- CONSOLE ---------- */
    .console-body{
        display:flex;
        flex-direction:column;
        gap:16px;
        padding:18px;
        flex:1;
    }
    .console-field label{
        display:block;
        font-size:.72rem;
        letter-spacing:1.2px;
        text-transform:uppercase;
        color:#8b98a8;
        margin-bottom:8px;
        font-weight:700;
    }
    .console-input{
        width:100%;
        background:#0b0d10;
        color:var(--text);
        border:1px solid rgba(255,255,255,.12);
        border-radius:13px;
        padding:11px 13px;
        font-size:.9rem;
        outline:none;
        transition:border-color .2s ease, box-shadow .2s ease;
    }
    .console-input::placeholder{ color:#6b7886; }
    .console-input:focus{
        border-color:rgba(0,242,254,.5);
        box-shadow:0 0 0 3px rgba(0,242,254,.12);
    }

    .totals-panel{
        background:linear-gradient(145deg,#1d2126,#15181d);
        border:1px solid rgba(57,255,20,.22);
        border-radius:18px;
        padding:18px;
        box-shadow:inset 0 1px 0 rgba(255,255,255,.05), 0 8px 24px rgba(0,0,0,.4);
    }
    .t-row{
        display:flex;
        justify-content:space-between;
        align-items:center;
        padding:6px 0;
        font-size:.88rem;
        color:#cfd8e3;
    }
    .t-grand{
        border-top:1px dashed rgba(57,255,20,.3);
        margin-top:8px;
        padding-top:12px;
        font-size:1.15rem;
        font-weight:800;
    }
    .t-grand span:last-child{
        font-size:1.45rem;
        color:#39ff14;
        text-shadow:0 0 16px rgba(57,255,20,.5);
    }

    .console-btn{
        width:100%;
        border:none;
        border-radius:14px;
        padding:14px;
        font-size:.95rem;
        font-weight:800;
        letter-spacing:1px;
        color:var(--text);
        cursor:pointer;
        transition:transform .18s ease, box-shadow .18s ease, filter .18s ease;
        display:flex;
        align-items:center;
        justify-content:center;
        gap:8px;
    }
    .btn-green{
        background:linear-gradient(135deg,#22c55e,#16a34a);
        box-shadow:0 8px 20px rgba(34,197,94,.35);
    }
    .btn-green:hover{
        transform:translateY(-1px);
        box-shadow:0 10px 26px rgba(34,197,94,.55);
    }
    .btn-red{
        background:linear-gradient(135deg,#ef4444,#b91c1c);
        box-shadow:0 8px 20px rgba(239,68,68,.3);
    }
    .btn-red:hover{
        transform:translateY(-1px);
        box-shadow:0 10px 26px rgba(239,68,68,.5);
    }
    .console-btn:active{ transform:scale(.98); }

    /* ---------- SCROLLBARS ---------- */
    .pos-product-list::-webkit-scrollbar,
    .cart-items::-webkit-scrollbar{ width:6px; }
    .pos-product-list::-webkit-scrollbar-track,
    .cart-items::-webkit-scrollbar-track{ background:transparent; }
    .pos-product-list::-webkit-scrollbar-thumb,
    .cart-items::-webkit-scrollbar-thumb{ background:rgba(0,242,254,.25); border-radius:6px; }

    /* ---------- RECEIPT MODAL (in-page) ---------- */
    .receipt-modal{
        position:fixed;
        inset:0;
        z-index:2000;
        display:none;
        align-items:flex-start;
        justify-content:center;
        padding:48px 16px 40px;
        overflow-y:auto;
    }
    .receipt-modal.open{ display:flex; }
    .receipt-modal-backdrop{
        position:fixed;
        inset:0;
        background:rgba(3,6,10,.8);
        backdrop-filter:blur(7px);
    }
    .receipt-modal-panel{
        position:relative;
        z-index:1;
        width:100%;
        max-width:420px;
        margin:0 auto;
    }
    .receipt-modal-bar{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        margin-bottom:14px;
        padding:11px 14px;
        background:rgba(13,17,23,.94);
        border:1px solid rgba(0,230,118,.22);
        border-radius:14px;
        box-shadow:0 14px 34px rgba(0,0,0,.55);
    }
    .rm-title{
        display:flex;align-items:center;gap:8px;
        font-size:.85rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--text);
    }
    .rm-title i{ color:#00e676; font-size:1rem; }
    .rm-actions{ display:flex; gap:8px; flex-shrink:0; }
    .rm-btn{
        display:inline-flex;align-items:center;gap:7px;
        font-family:inherit;font-size:.78rem;font-weight:700;
        padding:8px 14px;border-radius:10px;cursor:pointer;border:none;
        transition:transform .15s ease,box-shadow .15s ease,background .15s ease;
    }
    .rm-btn:active{ transform:scale(.97); }
    .rm-new{
        background:rgba(255,255,255,.06);
        color:#dfe6f0;
        border:1px solid rgba(255,255,255,.16);
    }
    .rm-new:hover{ background:rgba(0,242,254,.14); border-color:rgba(0,242,254,.5); color:#fff; }
    .rm-print{
        background:linear-gradient(135deg,#22c55e,#16a34a);
        color:var(--text);
        box-shadow:0 8px 20px rgba(34,197,94,.35);
    }
    .rm-print:hover{ transform:translateY(-1px); box-shadow:0 10px 26px rgba(34,197,94,.55); }
    .receipt-modal-body .receipt{ margin:0 auto; }

    /* Lock the page behind the open receipt. */
    body.receipt-open{ overflow:hidden; }

    /* In-page printing: only the receipt card reaches the paper. */
    @media print{
        body.receipt-open{ overflow:visible; }
        body.receipt-open .receipt-modal,
        body.receipt-open .receipt-modal-panel,
        body.receipt-open .receipt-modal-bar{
            position:static !important;
            display:block !important;
            padding:0 !important;
            margin:0 !important;
            max-width:none !important;
            width:auto !important;
            overflow:visible !important;
            background:none !important;
            border:none !important;
            box-shadow:none !important;
        }
        body.receipt-open .receipt-modal-backdrop{ display:none !important; }
    }
</style>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const $ = id => document.getElementById(id);

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = n => '₱' + parseFloat(n).toFixed(2);

    const THUMB_COLORS = [
        ['#f59e0b','#92400e'], ['#22c55e','#14532d'], ['#06b6d4','#164e63'],
        ['#a855f7','#581c87'], ['#f43f5e','#881337'], ['#3b82f6','#1e3a8a'],
        ['#ec4899','#831843']
    ];
    function colorFor(key){
        let h = 0;
        for (let i = 0; i < key.length; i++) h = (h * 31 + key.charCodeAt(i)) >>> 0;
        return THUMB_COLORS[h % THUMB_COLORS.length];
    }

    /* ---------------- CATEGORY FILTER ---------------- */
    function loadCategories(){
        return fetch('{{ route("pos.categories") }}')
            .then(r => r.json())
            .then(cats => {
                const sel = $('pos-category');
                sel.innerHTML = '<option value="all">All Categories</option>';
                cats.forEach(c => {
                    sel.insertAdjacentHTML('beforeend', `<option value="${esc(c)}">${esc(c)}</option>`);
                });
            });
    }

    /* ---------------- PRODUCT FEED ---------------- */
    function productRow(p){
        const cat = (p.category || p.type || 'Part').trim();
        const [c1, c2] = colorFor(cat || p.brand || p.part_name);
        const letter = (p.part_name || '?').charAt(0).toUpperCase();
        return `
            <div class="product-row">
                <div class="thumb" style="background:linear-gradient(135deg,${c1},${c2});">${esc(letter)}</div>
                <div class="p-info">
                    <div class="p-name">${esc(p.part_name)}</div>
                    <div class="p-sku">SKU: ${esc(p.item_code)}</div>
                    <div class="p-meta">${esc(p.brand || 'No Brand')} &middot; ${esc(cat)} &middot; Stock: ${p.stock_level}</div>
                </div>
                <div class="p-right">
                    <div class="p-price">${money(p.price)}</div>
                    <button class="add-btn add-cart" data-id="${p.id}" title="Add to cart">+</button>
                </div>
            </div>`;
    }

    function loadProducts(){
        // Trim before sending so trailing spaces do not silently zero the feed.
        const search = encodeURIComponent($('pos-search').value.trim());
        const category = encodeURIComponent(($('pos-category').value || 'all').trim());
        fetch(`/pos/search?search=${search}&category=${category}`)
            .then(r => r.json())
            .then(products => {
                let html;
                if (products.length === 0) {
                    html = `<div class="feed-empty"><i class="bi bi-search" style="font-size:1.8rem;"></i><div style="margin-top:8px;">No products found</div></div>`;
                } else {
                    html = products.map(productRow).join('');
                }
                $('product-list').innerHTML = html;
            });
    }

    /* ---------------- CART ---------------- */
    function loadCart(){
        fetch('{{ route("pos.getCart") }}')
            .then(r => r.json())
            .then(cart => {
                const keys = Object.keys(cart);
                const totalQty = keys.reduce((s,k) => s + (cart[k].qty || 0), 0);
                $('cart-count').textContent = totalQty;

                let subtotal = 0;
                let html;
                if (keys.length === 0) {
                    html = `<div class="cart-empty"><i class="bi bi-cart-x" style="font-size:2rem;"></i><div style="margin-top:8px;">Cart is empty</div></div>`;
                } else {
                    html = keys.map(id => {
                        const it = cart[id];
                        const sub = it.qty * it.price;
                        subtotal += sub;
                        return `
                            <div class="cart-row" data-price="${it.price}" data-stock="${it.stock ?? 0}">
                                <div class="c-item">
                                    <div class="c-name">${esc(it.name)}</div>
                                    <div class="c-sku">${esc(it.sku || 'No SKU')}</div>
                                </div>
                                <div class="c-qty">
                                    <button class="q-btn q-dec" data-id="${id}" title="Decrease">&minus;</button>
                                    <input type="number" class="q-input" data-id="${id}" value="${it.qty}" min="1" step="1" inputmode="numeric" aria-label="Quantity for ${esc(it.name)}">
                                    <button class="q-btn q-inc" data-id="${id}" title="Increase">+</button>
                                </div>
                                <div class="c-price">${money(it.price)}</div>
                                <div class="c-sub">${money(sub)}</div>
                                <button class="c-x remove-item" data-id="${id}" title="Remove"><i class="bi bi-x-lg"></i></button>
                            </div>`;
                    }).join('');
                }
                $('cart-items').innerHTML = html;

                $('subtotal').textContent = money(subtotal);
                $('cart-total').textContent = money(subtotal);
            });
    }

    /* ---------------- QTY CONTROLS ---------------- */
    // Debounce timers keyed by product id so typing a multi-digit quantity
    // only persists once the user pauses.
    const qtyTimers = {};

    // Clamp to a positive whole number no greater than the branch stock we
    // last saw. A stock of 0 (unknown) only enforces the lower bound.
    function clampQty(value, stock){
        let n = parseInt(value, 10);
        if (!Number.isFinite(n) || n < 1) n = 1;
        if (Number.isFinite(stock) && stock > 0 && n > stock) n = stock;
        return n;
    }

    function rowStock(row){
        const s = parseInt(row.dataset.stock, 10);
        return Number.isFinite(s) ? s : 0;
    }

    // Recompute each line, cart subtotal, count and grand total in place so
    // typing feels instant. VAT is applied server-side at checkout (the cart
    // has no VAT row), so the grand total keeps the existing subtotal basis.
    function recalcCartTotals(){
        let subtotal = 0;
        let totalQty = 0;

        document.querySelectorAll('#cart-items .cart-row').forEach(row => {
            const input = row.querySelector('.q-input');
            const price = parseFloat(row.dataset.price) || 0;
            const raw = input ? input.value.trim() : '';
            const qty = raw === '' ? 0 : Math.max(0, parseInt(raw, 10) || 0);
            const sub = price * qty;

            const subEl = row.querySelector('.c-sub');
            if (subEl) subEl.textContent = money(sub);

            subtotal += sub;
            totalQty += qty;
        });

        $('subtotal').textContent = money(subtotal);
        $('cart-total').textContent = money(subtotal);
        $('cart-count').textContent = totalQty;
    }

    // POST the quantity and reflect any server-side clamp back into the input.
    function persistQty(id, qty, input){
        return fetch('{{ route("pos.updateQty") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ id, qty })
        })
        .then(r => r.json())
        .then(cart => {
            if (!cart || !cart[id]) return cart;

            if (cart[id].stock != null) {
                const row = input && input.closest('.cart-row');
                if (row) row.dataset.stock = cart[id].stock;
            }

            const serverQty = parseInt(cart[id].qty, 10);
            if (input && document.body.contains(input) && Number.isFinite(serverQty)) {
                if (input.value !== String(serverQty)) input.value = serverQty;
                recalcCartTotals();
            }
            return cart;
        })
        .catch(err => { console.error('Update quantity failed:', err); return null; });
    }

    function setQty(id, qty, input){
        clearTimeout(qtyTimers[id]);
        return persistQty(id, qty, input);
    }

    function scheduleQtyPersist(input){
        const row = input.closest('.cart-row');
        if (!row) return;
        const id = input.dataset.id;

        clearTimeout(qtyTimers[id]);
        qtyTimers[id] = setTimeout(() => {
            // Leave a temporarily empty field alone; focusout/checkout will
            // restore a valid quantity.
            if (input.value.trim() === '') return;

            const qty = clampQty(input.value, rowStock(row));
            if (input.value !== String(qty)) input.value = qty;
            recalcCartTotals();
            setQty(id, qty, input);
        }, 400);
    }

    function finalizeQtyInput(input){
        if (!input || !document.body.contains(input)) return;
        const row = input.closest('.cart-row');
        if (!row) return;

        clearTimeout(qtyTimers[input.dataset.id]);
        // Empty, invalid or non-positive values revert to 1 (or the stock cap).
        const qty = clampQty(input.value, rowStock(row));
        input.value = qty;
        recalcCartTotals();
        setQty(input.dataset.id, qty, input);
    }

    // Persist every typed quantity before checkout so the session cart matches
    // exactly what the user sees on screen.
    function flushQtyInputs(){
        const jobs = [];
        document.querySelectorAll('#cart-items .q-input').forEach(input => {
            const row = input.closest('.cart-row');
            if (!row) return;

            clearTimeout(qtyTimers[input.dataset.id]);
            const qty = clampQty(input.value, rowStock(row));
            if (input.value !== String(qty)) input.value = qty;
            jobs.push(setQty(input.dataset.id, qty, input));
        });
        recalcCartTotals();
        return Promise.all(jobs);
    }

    // Instant recalculation while typing; debounced persistence.
    document.addEventListener('input', function (e) {
        const input = e.target.closest('.q-input');
        if (!input) return;
        recalcCartTotals();
        scheduleQtyPersist(input);
    });

    // On blur / commit, normalise empty or out-of-range values.
    document.addEventListener('focusout', function (e) {
        const input = e.target.closest('.q-input');
        if (input) finalizeQtyInput(input);
    });

    /* ---------------- DELEGATED CLICKS ---------------- */
    document.addEventListener('click', function (e) {
        const add = e.target.closest('.add-cart');
        if (add) {
            const btn = add;
            btn.classList.remove('pulse');
            void btn.offsetWidth;
            btn.classList.add('pulse');
            fetch('{{ route("pos.addToCart") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ id: btn.dataset.id })
            })
            .then(r => r.json())
            .then(() => loadCart())
            .catch(err => { console.error('Add to cart failed:', err); });
            return;
        }

        const inc = e.target.closest('.q-inc');
        if (inc) {
            const row = inc.closest('.cart-row');
            const input = row.querySelector('.q-input');
            const current = parseInt(input.value, 10);
            const step = Number.isFinite(current) ? current : 1;
            const next = clampQty(step + 1, rowStock(row));
            input.value = next;
            recalcCartTotals();
            setQty(inc.dataset.id, next, input);
            return;
        }

        const dec = e.target.closest('.q-dec');
        if (dec) {
            const row = dec.closest('.cart-row');
            const input = row.querySelector('.q-input');
            const current = parseInt(input.value, 10);
            const step = Number.isFinite(current) ? current : 2;
            const next = clampQty(step - 1, rowStock(row));
            input.value = next;
            recalcCartTotals();
            setQty(dec.dataset.id, next, input);
            return;
        }

        const rm = e.target.closest('.remove-item');
        if (rm) {
            fetch('{{ route("pos.removeFromCart") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ id: rm.dataset.id })
            })
            .then(r => r.json())
            .then(() => loadCart());
        }
    });

    /* ---------------- PAYMENT METHOD ---------------- */
    // Cash is the only supported method; shown as a static pill.
    const paymentMethod = 'cash';

    /* ---------------- SEARCH / FILTER ---------------- */
    let searchTimer;
    function scheduleSearch(){
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadProducts, 250);
    }
    // `input` covers paste/drag/autofill, which keyup does not fire for.
    $('pos-search').addEventListener('input', scheduleSearch);
    $('pos-search').addEventListener('keyup', scheduleSearch);
    $('pos-category').addEventListener('change', loadProducts);

    /* ---------------- ACTIONS ---------------- */
    $('clear-cart').addEventListener('click', function () {
        fetch('{{ route("pos.clearCart") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf }
        })
        .then(r => r.json())
        .then(() => loadCart());
    });

    /* ---------------- RECEIPT MODAL (in-page) ---------------- */
    const receiptModal = $('receipt-modal');
    const receiptBody = $('receipt-modal-body');

    function openReceiptModal(html){
        if (!receiptModal || !receiptBody) return;
        receiptBody.innerHTML = html || '';
        receiptModal.classList.add('open');
        receiptModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('receipt-open');
    }

    function closeReceiptModal(){
        if (!receiptModal) return;
        if (receiptBody) receiptBody.innerHTML = '';
        receiptModal.classList.remove('open');
        receiptModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('receipt-open');
    }

    $('receipt-new-sale').addEventListener('click', closeReceiptModal);
    $('receipt-print').addEventListener('click', function () { window.print(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && receiptModal && receiptModal.classList.contains('open')) {
            closeReceiptModal();
        }
    });
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-receipt-close]')) closeReceiptModal();
    });

    $('checkout-btn').addEventListener('click', function () {
        const customerIdEl = $('customer-id');
        const customerId = customerIdEl ? customerIdEl.value.trim() : '';

        // Persist any quantities still sitting in the inputs (including a
        // value the user typed but has not blurred yet) before selling.
        flushQtyInputs().then(() => fetch('{{ route("pos.checkout") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ payment_method: paymentMethod, customer_id: customerId })
        })
        .then(r => r.json().then(d => ({ ok: r.ok, d })))
        .then(({ ok, d }) => {
            if (ok) {
                if (customerIdEl) customerIdEl.value = '';
                loadCart();
                loadProducts();
                openReceiptModal(d.receipt_html);
            } else {
                alert(d.error);
            }
        })
        .catch(() => { alert('Checkout failed. Please try again.'); }));
    });

    /* ---------------- INIT ---------------- */
    loadCategories().then(loadProducts);
    loadCart();
});
</script>
@endsection
