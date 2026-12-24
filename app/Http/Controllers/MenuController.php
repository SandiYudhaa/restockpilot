<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $menus = Menu::with('recipes.ingredient')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();
        $ingredients = Ingredient::where('user_id', auth()->id())->orderBy('name')->get();

        return view('menus.index', compact('menus', 'ingredients'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'selling_price' => 'required|numeric|min:0',
        ]);

        auth()->user()->menus()->create($data);
        return back()->with('success', 'Menu berhasil dibuat.');
    }

    public function destroy(Menu $menu)
    {
        abort_if($menu->user_id !== auth()->id(), 403);
        $menu->delete();
        return back()->with('success', 'Menu dihapus.');
    }

    public function attachRecipe(Request $request, Menu $menu)
    {
        abort_if($menu->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'quantity_needed' => 'required|numeric|min:0.01',
        ]);

        Ingredient::where('user_id', auth()->id())->findOrFail($data['ingredient_id']);

        MenuRecipe::updateOrCreate(
            ['menu_id' => $menu->id, 'ingredient_id' => $data['ingredient_id']],
            ['quantity_needed' => $data['quantity_needed']]
        );

        return back()->with('success', 'Resep bahan ditambahkan ke menu.');
    }

    public function detachRecipe(Menu $menu, MenuRecipe $recipe)
    {
        abort_if($menu->user_id !== auth()->id() || $recipe->menu_id !== $menu->id, 403);
        $recipe->delete();
        return back()->with('success', 'Takaran resep dihapus.');
    }
}