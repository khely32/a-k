<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use App\Models\Sale;
use App\Models\Product;
use App\Models\Branch;
use App\Models\Inventory;
use App\Models\StockTransfer;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403, 'Only the owner can access reports.');
        }

        $branches = Branch::orderBy('branch_name')->get();

        $branchId = $request->get('branch_id', 'all');
        $reportDate = $this->resolveReportDate($request->get('date'));

        $data = $this->getReportData($branchId, $reportDate);

        $user = Auth::user();
        $userBranchId = (int) $user->branch_id;
        $userBranch = $userBranchId ? Branch::find($userBranchId) : null;
        $isMainBranch = $userBranch && $userBranch->isMainBranch();

        return view('reports.index', array_merge($data, compact(
            'branches',
            'branchId',
            'userBranchId',
            'isMainBranch'
        )));
    }

    /**
     * Normalise a date filter coming from the reports calendar. Invalid or
     * missing values fall back to the current business day.
     */
    private function resolveReportDate($date): Carbon
    {
        $today = Carbon::now('Asia/Manila')->startOfDay();

        if (! is_string($date) || trim($date) === '') {
            return $today;
        }

        $date = trim($date);

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $date, 'Asia/Manila')->startOfDay();
        } catch (\Exception $e) {
            return $today;
        }

        // createFromFormat() rolls invalid dates over (e.g. 2026-02-31), so
        // verify the round-trip before trusting the value.
        return $parsed->format('Y-m-d') === $date ? $parsed : $today;
    }

    private function reportDateLabel(Carbon $date): string
    {
        $today = Carbon::now('Asia/Manila')->startOfDay();

        if ($date->isSameDay($today)) {
            return 'Today';
        }

        if ($date->isSameDay($today->copy()->subDay())) {
            return 'Yesterday';
        }

        return $date->format('M d, Y');
    }

    public function reportData(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403);
        }

        $branchId = $request->get('branch_id', 'all');
        $reportDate = $this->resolveReportDate($request->get('date'));

        $raw = $this->getReportData($branchId, $reportDate);

        $raw['topProducts'] = $raw['topProducts']->map(function ($item) {
            $product = $item->product ?? null;
            if (!$product && isset($item->product_id)) {
                $product = \App\Models\Product::find($item->product_id);
            }
            return [
                'product_name' => $product->name ?? 'N/A',
                'brand'        => $product->brand ?? '-',
                'quantity'     => (int) ($item->quantity ?? $item->total_qty ?? 0),
                'price'        => (float) ($product->price ?? 0),
            ];
        })->toArray();

        return response()->json($raw);
    }

    public function dailyIncome(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403);
        }

        $days = (int) $request->get('days', 7);
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 7;
        }

        $branches = Branch::orderBy('id')->get();
        $branchNames = $branches->pluck('branch_name', 'id');
        $branchLabels = $branches->pluck('label', 'id');

        $branchParam = $request->get('branch', 'all');
        $filterBranchId = null;
        if ($branchParam !== 'all' && $branchParam !== null && $branchParam !== '') {
            $requested = (int) $branchParam;
            if ($requested > 0 && $branchNames->has($requested)) {
                $filterBranchId = $requested;
            }
        }

        $anchor = $this->resolveReportDate($request->get('date'));
        $todayStart = Carbon::now('Asia/Manila')->startOfDay();
        $rangeStart = $anchor->copy()->subDays($days - 1)->startOfDay();
        $rangeEnd = $anchor->copy()->addDay()->startOfDay();

        $query = Sale::where('created_at', '>=', $rangeStart)
            ->where('created_at', '<', $rangeEnd);

        if ($filterBranchId !== null) {
            $query->where('branch_id', $filterBranchId);
        }

        $sales = $query->get(['branch_id', 'created_at', 'total_amount']);

        $buckets = [];
        for ($i = 0; $i < $days; $i++) {
            $buckets[$rangeStart->copy()->addDays($i)->format('Y-m-d')] = [
                'transactions' => 0,
                'total'        => 0.0,
                'branches'     => [],
            ];
        }

        foreach ($sales as $sale) {
            $key = Carbon::parse($sale->created_at)->format('Y-m-d');
            if (! isset($buckets[$key])) {
                continue;
            }

            $amount = (float) $sale->total_amount;
            $branchId = $sale->branch_id === null ? 0 : (int) $sale->branch_id;

            $buckets[$key]['transactions']++;
            $buckets[$key]['total'] += $amount;

            if (! isset($buckets[$key]['branches'][$branchId])) {
                $buckets[$key]['branches'][$branchId] = [
                    'transactions' => 0,
                    'total'        => 0.0,
                ];
            }

            $buckets[$key]['branches'][$branchId]['transactions']++;
            $buckets[$key]['branches'][$branchId]['total'] += $amount;
        }

        $max = 0.0;
        foreach ($buckets as $bucket) {
            $max = max($max, $bucket['total']);
        }

        $todayKey = $todayStart->format('Y-m-d');
        $yesterdayKey = $todayStart->copy()->subDay()->format('Y-m-d');

        $list = [];
        foreach (array_reverse($buckets, true) as $dateKey => $bucket) {
            $date = Carbon::createFromFormat('Y-m-d', $dateKey, 'Asia/Manila');

            if ($dateKey === $todayKey) {
                $relative = 'Today';
            } elseif ($dateKey === $yesterdayKey) {
                $relative = 'Yesterday';
            } else {
                $relative = $date->format('l');
            }

            $dayTotal = $bucket['total'];

            $breakdown = [];
            foreach ($bucket['branches'] as $branchId => $figures) {
                $breakdown[] = [
                    'branch_id'     => $branchId === 0 ? null : $branchId,
                    'branch_name'   => $branchId === 0
                        ? 'Unassigned'
                        : ($branchLabels[$branchId] ?? $branchNames[$branchId] ?? "Branch #{$branchId}"),
                    'transactions'  => $figures['transactions'],
                    'total'         => round($figures['total'], 2),
                    'share'         => $dayTotal > 0
                        ? round(($figures['total'] / $dayTotal) * 100, 1)
                        : 0.0,
                ];
            }

            usort($breakdown, fn ($a, $b) => $b['total'] <=> $a['total']);

            $list[] = [
                'date'         => $date->format('M d, Y'),
                'iso'          => $dateKey,
                'relative'     => $relative,
                'transactions' => $bucket['transactions'],
                'total'        => round($dayTotal, 2),
                'share'        => $max > 0 ? round(($dayTotal / $max) * 100, 1) : 0.0,
                'is_today'     => $dateKey === $todayKey,
                // A single-branch filter already scopes the row, so the
                // per-branch expansion would only repeat that one branch.
                'branches'     => $filterBranchId === null ? $breakdown : [],
            ];
        }

        $periodTotal = array_sum(array_column($list, 'total'));

        $todayBucket = $buckets[$anchor->format('Y-m-d')] ?? ['transactions' => 0, 'total' => 0.0];
        $periodTransactions = array_sum(array_column($list, 'transactions'));

        return response()->json([
            'days'         => $days,
            'anchor'       => $anchor->format('Y-m-d'),
            'anchor_label' => $this->reportDateLabel($anchor),
            'is_anchor_today' => $anchor->isSameDay($todayStart),
            'period_total' => round($periodTotal, 2),
            'period_txn'   => $periodTransactions,
            'max'          => round($max, 2),
            'branch'       => $filterBranchId,
            'branch_label' => $filterBranchId === null
                ? 'All Branches'
                : ($branchLabels[$filterBranchId] ?? "Branch #{$filterBranchId}"),
            'today'        => [
                'transactions' => $todayBucket['transactions'],
                'total'        => round($todayBucket['total'], 2),
            ],
            'list'         => $list,
        ]);
    }

    private function getReportData($branchId, ?Carbon $reportDate = null)
    {
        $reportDate = $reportDate
            ? $reportDate->copy()->startOfDay()
            : Carbon::now('Asia/Manila')->startOfDay();

        $dayStart = $reportDate->copy()->startOfDay();
        $dayEnd = $reportDate->copy()->addDay()->startOfDay();

        $isAll = ($branchId === 'all' || $branchId === null);

        if ($isAll) {
            // ═══ OVERALL / ALL BRANCHES ═══
            $totalProducts = Inventory::where('quantity', '>', 0)
                ->distinct('product_id')
                ->count('product_id');

            $totalInventory = Inventory::sum('quantity');

            $allInventory = Inventory::all();
            $lowStockProducts = 0;
            $inStock = 0;
            $lowStock = 0;
            $outOfStock = 0;
            foreach ($allInventory as $item) {
                if ($item->quantity <= 0) {
                    $outOfStock++;
                } elseif ($item->quantity <= 5) {
                    $lowStock++;
                    $lowStockProducts++;
                } else {
                    $inStock++;
                }
            }

            $pendingTransfers = StockTransfer::where('status', 'pending')->count();

            $totalRevenue = Sale::where('created_at', '>=', $dayStart)
                ->where('created_at', '<', $dayEnd)
                ->sum('total_amount');

            $inventoryValue = Inventory::join('products', 'inventories.product_id', '=', 'products.id')
                ->selectRaw('SUM(inventories.quantity * products.price) as total')
                ->value('total') ?? 0;

            $topProducts = Inventory::select('product_id', DB::raw('SUM(quantity) as quantity'))
                ->where('quantity', '>', 0)
                ->groupBy('product_id')
                ->orderByDesc('quantity')
                ->take(10)
                ->get();

        } else {
            // ═══ SINGLE BRANCH ═══
            $invQuery = Inventory::where('inventories.branch_id', $branchId);

            $totalProducts = Product::where('products.branch_id', $branchId)->count();
            $totalInventory = (clone $invQuery)->sum('inventories.quantity');

            $allInventory = (clone $invQuery)->get();
            $lowStockProducts = 0;
            $inStock = 0;
            $lowStock = 0;
            $outOfStock = 0;
            foreach ($allInventory as $item) {
                if ($item->quantity <= 0) {
                    $outOfStock++;
                } elseif ($item->quantity <= 5) {
                    $lowStock++;
                    $lowStockProducts++;
                } else {
                    $inStock++;
                }
            }

            $pendingTransfers = StockTransfer::where('status', 'pending')
                ->where(function ($q) use ($branchId) {
                    $q->where('from_branch_id', $branchId)
                      ->orWhere('to_branch_id', $branchId);
                })->count();

            $totalRevenue = Sale::where('branch_id', $branchId)
                ->where('created_at', '>=', $dayStart)
                ->where('created_at', '<', $dayEnd)
                ->sum('total_amount');

            $inventoryValue = (clone $invQuery)
                ->join('products', 'inventories.product_id', '=', 'products.id')
                ->selectRaw('SUM(inventories.quantity * products.price) as total')
                ->value('total') ?? 0;

            $topProducts = (clone $invQuery)->with('product')
                ->orderByDesc('inventories.quantity')
                ->take(10)
                ->get();
        }

        // ─── PER-BRANCH STOCK-STATUS BREAKDOWN (ALL BRANCHES, realtime) ───
        $branchStocks = Branch::with('inventories')->orderBy('branch_name')->get()
            ->map(function ($branch) {
                $in = 0; $low = 0; $out = 0;
                foreach ($branch->inventories as $inv) {
                    if ($inv->quantity <= 0) {
                        $out++;
                    } elseif ($inv->quantity <= 5) {
                        $low++;
                    } else {
                        $in++;
                    }
                }
                return [
                    'branch_id'     => $branch->id,
                    'branch_name'   => $branch->isMainBranch() ? 'Main Branch' : $branch->branch_name,
                    'in_stock'      => $in,
                    'low_stock'     => $low,
                    'out_of_stock'  => $out,
                    'total'         => $in + $low + $out,
                ];
            })->values();

        return compact(
            'totalProducts',
            'totalInventory',
            'lowStockProducts',
            'pendingTransfers',
            'inventoryValue',
            'totalRevenue',
            'topProducts',
            'inStock',
            'lowStock',
            'outOfStock',
            'branchStocks'
        ) + [
            'reportDateIso'     => $reportDate->format('Y-m-d'),
            'reportDateLabel'   => $this->reportDateLabel($reportDate),
            'isReportDateToday' => $reportDate->isSameDay(Carbon::now('Asia/Manila')),
        ];
    }

    public function sales(Request $request)
    {
        $user = Auth::user();

        $query = Sale::with([
            'branch',
            'user',
            'items.product'
        ]);

        if (!in_array($user->role, ['owner', 'admin'])) {
            $query->where('branch_id', $user->branch_id);
        } elseif ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->start_date) {
            $query->where('created_at', '>=', Carbon::parse($request->start_date, 'Asia/Manila')->startOfDay());
        }

        if ($request->end_date) {
            $query->where('created_at', '<=', Carbon::parse($request->end_date, 'Asia/Manila')->endOfDay());
        }

        $sales = $query->latest()->get();
        $branches = Branch::all();

        return view('reports.sales', compact('sales', 'branches'));
    }

    public function transactionHistory(Request $request)
    {
        $user = Auth::user();

        $query = Sale::with([
            'branch',
            'user',
            'items.product'
        ]);

        if (!in_array($user->role, ['owner', 'admin'])) {
            $query->where('branch_id', $user->branch_id);
        } elseif ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->start_date) {
            $query->where('created_at', '>=', Carbon::parse($request->start_date, 'Asia/Manila')->startOfDay());
        }

        if ($request->end_date) {
            $query->where('created_at', '<=', Carbon::parse($request->end_date, 'Asia/Manila')->endOfDay());
        }

        $grandTotal = (clone $query)->sum('total_amount');
        $sales = $query->latest()->paginate(15)->withQueryString();
        $branches = in_array($user->role, ['owner', 'admin']) ? Branch::all() : collect();

        return view('reports.transaction_history', compact('sales', 'branches', 'grandTotal'));
    }

    public function transactionData(Request $request)
    {
        $user = Auth::user();

        $query = Sale::with([
            'branch',
            'user',
            'items.product'
        ]);

        if (!in_array($user->role, ['owner', 'admin'])) {
            $query->where('branch_id', $user->branch_id);
        } elseif ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->start_date) {
            $query->where('created_at', '>=', Carbon::parse($request->start_date, 'Asia/Manila')->startOfDay());
        }

        if ($request->end_date) {
            $query->where('created_at', '<=', Carbon::parse($request->end_date, 'Asia/Manila')->endOfDay());
        }

        $grandTotal = (clone $query)->sum('total_amount');
        $sales = $query->latest()->paginate(15)->withQueryString();

        $data = $sales->getCollection()->map(function ($sale) {
            return [
                'id'             => $sale->id,
                'created_at'     => $sale->created_at->format('M d, Y'),
                'created_time'   => $sale->created_at->format('h:i A'),
                'branch'         => $sale->branch->branch_name ?? 'N/A',
                'cashier'        => $sale->user->name ?? 'N/A',
                'items'          => $sale->items->map(function ($item) {
                    return [
                        'quantity' => (int) $item->quantity,
                        'name'     => $item->product->name ?? 'Unknown',
                    ];
                }),
                'payment_method' => $sale->payment_method ?? 'cash',
                'total'          => (float) $sale->total_amount,
            ];
        })->values();

        return response()->json([
            'timestamp'   => now()->toIso8601String(),
            'sales'       => $data,
            'grand_total' => round((float) $grandTotal, 2),
            'pagination'  => [
                'current_page' => $sales->currentPage(),
                'last_page'    => $sales->lastPage(),
                'per_page'     => $sales->perPage(),
                'total'        => $sales->total(),
                'from'         => $sales->firstItem(),
                'to'           => $sales->lastItem(),
            ],
        ]);
    }

    public function inventory()
    {
        $user = Auth::user();

        $query = Inventory::with([
            'product',
            'branch'
        ]);

        if (!in_array($user->role, ['owner', 'admin'])) {
            $query->where('branch_id', $user->branch_id);
        }

        $inventories = $query->get();

        return view(
            'reports.inventory',
            compact('inventories')
        );
    }

    public function branchAnalytics(Request $request)
    {
        if (Auth::user()->role !== 'owner') {
            abort(403);
        }

        $branchId = $request->get('branch_id', 'all');
        $months = 6;
        $now = $this->resolveReportDate($request->get('date'));

        $palette = ['#10B981', '#06B6D4', '#F59E0B', '#8B5CF6', '#F43F5E', '#6366F1'];

        $monthLabels = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $monthLabels[] = $now->copy()->subMonths($i)->format('M Y');
        }

        $branches = Branch::orderBy('branch_name')->get();
        $branchMonthly = [];
        $branchTotals = [];

        foreach ($branches as $br) {
            $bid = (int) $br->id;
            $monthly = [];
            $totalRevenue = 0;

            for ($i = $months - 1; $i >= 0; $i--) {
                $mStart = $now->copy()->subMonths($i)->startOfMonth()->startOfDay();
                $mEnd = $now->copy()->subMonths($i)->endOfMonth()->endOfDay();

                $rev = Sale::where('branch_id', $bid)
                    ->whereBetween('created_at', [$mStart, $mEnd])
                    ->sum('total_amount');

                $monthly[] = round((float) $rev, 2);
                $totalRevenue += (float) $rev;
            }

            $branchMonthly[$bid] = $monthly;
            $branchTotals[$bid] = round($totalRevenue, 2);
        }

        $analytics = [];
        $branchIndex = 0;

        foreach ($branches as $br) {
            $bid = (int) $br->id;
            $monthly = $branchMonthly[$bid] ?? [];
            $revenue = $branchTotals[$bid] ?? 0;

            $maxMonth = max($monthly ?: [0]);
            $target = round($maxMonth * 1.25, 2);
            if ($target < 1000) $target = 1000;

            $avgMonthly = count($monthly) > 0 ? array_sum($monthly) / count($monthly) : 0;
            $completionRate = $target > 0 ? round(($avgMonthly / $target) * 100, 1) : 0;

            $prevMonth = count($monthly) >= 2 ? $monthly[count($monthly) - 2] : 0;
            $currMonth = count($monthly) >= 1 ? $monthly[count($monthly) - 1] : 0;
            $growthRate = $prevMonth > 0 ? round((($currMonth - $prevMonth) / $prevMonth) * 100, 1) : 0;

            $delta = $target - $avgMonthly;

            $analytics[$bid] = [
                'branch_id'       => $bid,
                'branch_name'     => $br->isMainBranch() ? 'Main Branch' : $br->branch_name,
                'color'           => $palette[$branchIndex % count($palette)],
                'monthly'         => $monthly,
                'total_revenue'   => round($revenue, 2),
                'target'          => $target,
                'avg_monthly'     => round($avgMonthly, 2),
                'completion_rate' => $completionRate,
                'delta'           => round($delta, 2),
                'growth_rate'     => $growthRate,
            ];

            $branchIndex++;
        }

        $comparison = [];
        foreach ($analytics as $a) {
            $comparison[] = [
                'branch'    => $a['branch_name'],
                'revenue'   => $a['total_revenue'],
                'target'    => $a['target'],
                'rate'      => $a['completion_rate'],
                'growth'    => $a['growth_rate'],
                'color'     => $a['color'],
            ];
        }

        return response()->json([
            'months'      => $monthLabels,
            'anchor'      => $now->format('Y-m-d'),
            'branches'    => $analytics,
            'comparison'  => $comparison,
        ]);
    }
}