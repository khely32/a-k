<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Inventory;
use App\Models\StockTransfer;
use App\Models\Branch;
use App\Models\Sale;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $branchId = $user->branch_id;
        $isOwner = in_array($user->role, ['owner', 'admin'], true);

        // Owner/admin sees all-branch totals; staff sees only their branch.
        $statsScope = $isOwner ? null : $branchId;

        $salesQuery = Sale::query();
        $inventoryQuery = Inventory::query()->where('inventories.branch_id', '>', 0);
        $transferQuery = StockTransfer::query()->where('status', 'pending');

        if ($statsScope) {
            $salesQuery->where('branch_id', $statsScope);
            $inventoryQuery->where('inventories.branch_id', $statsScope);
            $transferQuery->where('from_branch_id', $statsScope);
        }

        $totalSales = (clone $salesQuery)->today()->sum('total_amount');
        $totalRevenueAllTime = (clone $salesQuery)->sum('total_amount');
        $totalProducts = (clone $inventoryQuery)->distinct('product_id')->count('product_id');
        $totalInventory = (clone $inventoryQuery)->sum('quantity');
        $lowStock = (clone $inventoryQuery)->where('quantity', '>', 0)->where('quantity', '<=', 5)->count();
        $outOfStock = (clone $inventoryQuery)->where('quantity', 0)->count();
        $awaitingApproval = (clone $transferQuery)->count();

        $inventoryValueQuery = Inventory::query()
            ->join('products', 'inventories.product_id', '=', 'products.id');
        if ($statsScope) {
            $inventoryValueQuery->where('inventories.branch_id', $statsScope);
        }
        $inventoryValue = $inventoryValueQuery
            ->selectRaw('SUM(inventories.quantity * products.price) as total')
            ->value('total') ?? 0;

        $topProductsQuery = Inventory::query()->with('product')->orderByDesc('inventories.quantity');
        if ($statsScope) {
            $topProductsQuery->where('inventories.branch_id', $statsScope);
        }
        $topProducts = $topProductsQuery->take(5)->get();

        $recentSalesQuery = Sale::with(['user', 'items.product'])->latest();
        if ($statsScope) {
            $recentSalesQuery->where('branch_id', $statsScope);
        }
        $recentSales = $recentSalesQuery->take(5)->get();

        $branchesQuery = Branch::orderBy('id');
        if (!$isOwner) {
            $branchesQuery->where('id', $branchId);
        }

        $branchSummary = $branchesQuery->get()->map(function ($branch) {
            $branch->product_count = Inventory::where('branch_id', $branch->id)->count();
            $branch->total_qty = Inventory::where('branch_id', $branch->id)->sum('quantity');
            $branch->daily_revenue = Sale::where('branch_id', $branch->id)->today()->sum('total_amount');
            $branch->total_revenue = Sale::where('branch_id', $branch->id)->sum('total_amount');
            $branch->low_stock = Inventory::where('branch_id', $branch->id)->where('quantity', '>', 0)->where('quantity', '<=', 5)->count();
            $branch->out_of_stock = Inventory::where('branch_id', $branch->id)->where('quantity', 0)->count();
            return $branch;
        });

        $pendingTransfersQuery = StockTransfer::with(['fromBranch', 'toBranch', 'product'])
            ->where('status', 'pending')
            ->latest();
        if ($statsScope) {
            $pendingTransfersQuery->where('from_branch_id', $statsScope);
        }
        $pendingTransfers = $pendingTransfersQuery->take(5)->get();

        $criticalStocksQuery = Inventory::with(['product', 'branch'])
            ->where(function ($q) {
                $q->where('quantity', 0)
                  ->orWhere(function ($q2) {
                      $q2->where('quantity', '>', 0)->where('quantity', '<=', 5);
                  });
            })
            ->orderByRaw('CASE WHEN quantity = 0 THEN 0 ELSE 1 END')
            ->orderBy('quantity')
            ->orderByDesc('updated_at');
        if ($statsScope) {
            $criticalStocksQuery->where('inventories.branch_id', $statsScope);
        }
        $criticalStocks = $criticalStocksQuery->take(6)->get();

        $stats = [
            'total_sales'          => $totalSales,
            'total_revenue_all_time' => $totalRevenueAllTime,
            'active_products'      => $totalProducts,
            'low_stock'            => $lowStock,
            'out_of_stock'         => $outOfStock,
            'total_transfers'      => $awaitingApproval,
            'total_products'       => $totalProducts,
            'total_inventory'      => $totalInventory,
            'inventory_value'      => $inventoryValue,
        ];

        return view('dashboard', compact('user', 'stats', 'topProducts', 'recentSales', 'branchSummary', 'isOwner', 'pendingTransfers', 'criticalStocks'));
    }
}
