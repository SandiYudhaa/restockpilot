@extends('layouts.app')

@section('title', 'Menu & Resep')

@section('content')
<div class="space-y-8">
    <div>
        <h1 class="text-xl font-semibold">Menu &amp; Resep (Bill of Materials)</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Definisikan takaran bahan untuk setiap menu agar penjualan otomatis memotong stok dan Agen AI mampu menghitung kebutuhan pesanan acara.</p>
    </div>

    {{-- Form Tambah Menu --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
        <h2 class="text-base font-semibold mb-4">Tambah Menu Baru</h2>
        <form method="POST" action="{{ route('menus.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Nama Menu</label>
                <input type="text" name="name" required placeholder="Contoh: Es Kopi Susu Gula Aren"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Harga Jual (Rp)</label>
                <input type="number" min="0" name="selling_price" required placeholder="22000"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <button type="submit"
                        class="w-full sm:w-auto px-5 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-sm font-medium hover:opacity-90 transition">
                    Simpan Menu
                </button>
            </div>
        </form>
    </section>

    {{-- Daftar Menu & Komposisi Resep --}}
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @forelse ($menus as $menu)
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-base font-semibold">{{ $menu->name }}</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Harga jual: Rp {{ number_format($menu->selling_price, 0, ',', '.') }}</p>
                    </div>
                    <form method="POST" action="{{ route('menus.destroy', $menu) }}"
                          onsubmit="return confirm('Hapus menu {{ $menu->name }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3 py-1 rounded-lg border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 text-xs font-medium">
                            Hapus Menu
                        </button>
                    </form>
                </div>

                <div class="space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Takaran Bahan per 1 Porsi</p>
                    @forelse ($menu->recipes as $recipe)
                        <div class="flex items-center justify-between text-sm py-1.5 border-b border-slate-100 dark:border-slate-800 last:border-0">
                            <span>{{ $recipe->ingredient->name }}</span>
                            <div class="flex items-center gap-3">
                                <span class="font-medium">{{ number_format($recipe->quantity_needed, 2, ',', '.') }} {{ $recipe->ingredient->unit }}</span>
                                <form method="POST" action="{{ route('menus.recipe.destroy', [$menu, $recipe]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 dark:text-rose-400 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada komposisi resep untuk menu ini.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('menus.recipe.store', $menu) }}"
                      class="pt-3 border-t border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-3 gap-2 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Bahan Baku</label>
                        <select name="ingredient_id" required
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs">
                            <option value="">Pilih bahan...</option>
                            @foreach ($ingredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1">Takaran</label>
                        <input type="number" step="0.01" min="0.01" name="quantity_needed" required placeholder="120"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-2.5 py-2 text-xs">
                    </div>
                    <button type="submit"
                            class="px-3 py-2 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-medium">
                        Tambah Takaran
                    </button>
                </form>
            </div>
        @empty
            <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 text-sm text-slate-500">
                Belum ada menu terdaftar.
            </div>
        @endforelse
    </section>
</div>
@endsection