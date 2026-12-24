<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\SalesTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Catat penjualan dan otomatis potong stok bahan sesuai resep (Bill of Materials).
     */
    public function recordSale(int $userId, int $menuId, int $quantitySold): SalesTransaction
    {
        return DB::transaction(function () use ($userId, $menuId, $quantitySold) {
            $menu = Menu::with('recipes.ingredient')
                ->where('user_id', $userId)
                ->findOrFail($menuId);

            foreach ($menu->recipes as $recipe) {
                $totalUsed = $recipe->quantity_needed * $quantitySold;
                $ingredient = $recipe->ingredient;

                $newStock = max(0, $ingredient->current_stock - $totalUsed);
                $ingredient->update(['current_stock' => $newStock]);
            }

            return SalesTransaction::create([
                'user_id' => $userId,
                'menu_id' => $menu->id,
                'quantity_sold' => $quantitySold,
                'total_revenue' => $menu->selling_price * $quantitySold,
                'sold_at' => now(),
            ]);
        });
    }

    /**
     * Hitung kecepatan pemakaian harian (burn rate) & estimasi hari tersisa.
     * Dipakai oleh Dashboard dan Tool Agen AI.
     */
    public function getInventoryAnalytics(int $userId, int $lookbackDays = 7): array
    {
        $since = Carbon::now()->subDays($lookbackDays);

        $ingredients = Ingredient::where('user_id', $userId)->orderBy('name')->get();
        $recentSales = SalesTransaction::with('menu.recipes')
            ->where('user_id', $userId)
            ->where('sold_at', '>=', $since)
            ->get();

        $usageMap = [];
        foreach ($recentSales as $sale) {
            if (! $sale->menu) {
                continue;
            }
            foreach ($sale->menu->recipes as $recipe) {
                $ingId = $recipe->ingredient_id;
                $usageMap[$ingId] = ($usageMap[$ingId] ?? 0) + ($recipe->quantity_needed * $sale->quantity_sold);
            }
        }

        $report = [];
        foreach ($ingredients as $ing) {
            $totalUsed = $usageMap[$ing->id] ?? 0;
            $dailyBurnRate = round($totalUsed / max(1, $lookbackDays), 2);
            $daysRemaining = $dailyBurnRate > 0
                ? round($ing->current_stock / $dailyBurnRate, 1)
                : null;

            $status = 'AMAN';
            if ($ing->current_stock <= $ing->min_threshold || ($daysRemaining !== null && $daysRemaining <= 2)) {
                $status = 'KRITIS';
            } elseif ($daysRemaining !== null && $daysRemaining <= 4) {
                $status = 'MENIPIS';
            }

            $report[] = [
                'ingredient_id' => $ing->id,
                'name' => $ing->name,
                'unit' => $ing->unit,
                'current_stock' => (float) $ing->current_stock,
                'min_threshold' => (float) $ing->min_threshold,
                'shelf_life_days' => (int) $ing->shelf_life_days,
                'daily_burn_rate' => $dailyBurnRate,
                'days_remaining' => $daysRemaining,
                'status' => $status,
            ];
        }

        return $report;
    }
}