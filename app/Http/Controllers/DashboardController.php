<?php

namespace App\Http\Controllers;

use App\Models\AgentActionLog;
use App\Models\PurchaseOrder;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(InventoryService $inventoryService)
    {
        $user = auth()->user();
        $analytics = $inventoryService->getInventoryAnalytics($user->id);

        $criticalCount = collect($analytics)->where('status', 'KRITIS')->count();
        $lowCount = collect($analytics)->where('status', 'MENIPIS')->count();

        $pendingOrders = PurchaseOrder::with(['supplier', 'items.ingredient'])
            ->where('user_id', $user->id)
            ->where('status', 'PENDING_APPROVAL')
            ->latest()
            ->get();

        $recentOrders = PurchaseOrder::with(['supplier'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['APPROVED', 'REJECTED'])
            ->latest()
            ->take(5)
            ->get();

        $recentLogs = AgentActionLog::where('user_id', $user->id)
            ->latest()
            ->take(15)
            ->get();

        return view('dashboard', compact(
            'user', 'analytics', 'criticalCount', 'lowCount',
            'pendingOrders', 'recentOrders', 'recentLogs'
        ));
    }

    public function updateBudget(Request $request)
    {
        $data = $request->validate([
            'available_cash_budget' => 'required|numeric|min:0',
        ]);

        auth()->user()->update([
            'available_cash_budget' => $data['available_cash_budget'],
        ]);

        return back()->with('success', 'Anggaran kas belanja berhasil diperbarui.');
    }
}