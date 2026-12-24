<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Http\Request;

class IngredientController extends Controller
{
    public function index()
    {
        $ingredients = Ingredient::where('user_id', auth()->id())->latest()->get();
        return view('ingredients.index', compact('ingredients'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'unit' => 'required|string|max:20',
            'current_stock' => 'required|numeric|min:0',
            'min_threshold' => 'required|numeric|min:0',
            'shelf_life_days' => 'required|integer|min:1',
        ]);

        auth()->user()->ingredients()->create($data);
        return back()->with('success', 'Bahan baku berhasil ditambahkan.');
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        abort_if($ingredient->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'unit' => 'required|string|max:20',
            'current_stock' => 'required|numeric|min:0',
            'min_threshold' => 'required|numeric|min:0',
            'shelf_life_days' => 'required|integer|min:1',
        ]);

        $ingredient->update($data);
        return back()->with('success', 'Data bahan baku diperbarui.');
    }

    public function destroy(Ingredient $ingredient)
    {
        abort_if($ingredient->user_id !== auth()->id(), 403);
        $ingredient->delete();
        return back()->with('success', 'Bahan baku dihapus.');
    }
}