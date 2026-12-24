<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Supplier;
use App\Models\SupplierIngredient;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::with('catalogItems.ingredient')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();
        $ingredients = Ingredient::where('user_id', auth()->id())->orderBy('name')->get();

        return view('suppliers.index', compact('suppliers', 'ingredients'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'whatsapp_number' => 'required|string|max:25',
            'lead_time_days' => 'required|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        auth()->user()->suppliers()->create($data);
        return back()->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function destroy(Supplier $supplier)
    {
        abort_if($supplier->user_id !== auth()->id(), 403);
        $supplier->delete();
        return back()->with('success', 'Supplier dihapus.');
    }

    public function attachIngredient(Request $request, Supplier $supplier)
    {
        abort_if($supplier->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'unit_price' => 'required|numeric|min:1',
            'pack_size' => 'required|numeric|min:1',
            'min_order_qty' => 'required|integer|min:1',
        ]);

        Ingredient::where('user_id', auth()->id())->findOrFail($data['ingredient_id']);

        SupplierIngredient::updateOrCreate(
            ['supplier_id' => $supplier->id, 'ingredient_id' => $data['ingredient_id']],
            [
                'unit_price' => $data['unit_price'],
                'pack_size' => $data['pack_size'],
                'min_order_qty' => $data['min_order_qty'],
            ]
        );

        return back()->with('success', 'Harga katalog supplier tersimpan.');
    }

    public function detachIngredient(Supplier $supplier, SupplierIngredient $catalogItem)
    {
        abort_if($supplier->user_id !== auth()->id() || $catalogItem->supplier_id !== $supplier->id, 403);
        $catalogItem->delete();
        return back()->with('success', 'Item katalog dihapus.');
    }
}