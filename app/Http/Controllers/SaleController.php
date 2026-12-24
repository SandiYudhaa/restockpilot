<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\SalesTransaction;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index()
    {
        $menus = Menu::with('recipes.ingredient')->where('user_id', auth()->id())->orderBy('name')->get();
        $sales = SalesTransaction::with('menu')
            ->where('user_id', auth()->id())
            ->latest('sold_at')
            ->take(30)
            ->get();

        return view('sales.index', compact('menus', 'sales'));
    }

    public function store(Request $request, InventoryService $inventoryService)
    {
        $data = $request->validate([
            'menu_id' => 'required|exists:menus,id',
            'quantity_sold' => 'required|integer|min:1',
        ]);

        $inventoryService->recordSale(auth()->id(), (int) $data['menu_id'], (int) $data['quantity_sold']);

        return back()->with('success', 'Penjualan dicatat dan stok bahan otomatis terpotong.');
    }
}