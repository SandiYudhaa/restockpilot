@extends('layouts.app')

@section('title', 'Pencatatan Penjualan')

@section('content')
<div class="space-y-8">
    <div>
        <h1 class="text-xl font-semibold">Pencatatan Penjualan</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Setiap transaksi yang dicatat otomatis memotong stok bahan baku sesuai resep dan memperbarui perhitungan burn rate harian.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Input Penjualan --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 h-fit">
            <h2 class="text-base font-semibold mb-4">Catat Penjualan Baru</h2>
            <form method="POST" action="{{ route('sales.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Pilih Menu</label>
                    <select name="menu_id" required
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2.5 text-sm">
                        <option value="">Pilih menu...</option>
                        @foreach ($menus as $menu)
                            <option value="{{ $menu->id }}">
                                {{ $menu->name }} — Rp {{ number_format($menu->selling_price, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Jumlah Terjual (Cup / Porsi)</label>
                    <input type="number" min="1" name="quantity_sold" required value="1"
                           class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2.5 text-sm">
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 py-2.5 text-sm font-medium hover:opacity-90 transition">
                    Simpan Penjualan &amp; Potong Stok
                </button>
            </form>
        </section>

        {{-- Riwayat 30 Penjualan Terakhir --}}
        <section class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
            <h2 class="text-base font-semibold mb-4">Riwayat Penjualan Terbaru</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-2 pr-3">Waktu</th>
                            <th class="py-2 px-3">Menu</th>
                            <th class="py-2 px-3 text-right">Jumlah</th>
                            <th class="py-2 pl-3 text-right">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($sales as $sale)
                            <tr>
                                <td class="py-3 pr-3 text-xs text-slate-500 dark:text-slate-400">
                                    {{ optional($sale->sold_at)->format('d M Y H:i') }}
                                </td>
                                <td class="py-3 px-3 font-medium">{{ $sale->menu->name ?? 'Menu dihapus' }}</td>
                                <td class="py-3 px-3 text-right">{{ $sale->quantity_sold }} porsi</td>
                                <td class="py-3 pl-3 text-right font-medium">Rp {{ number_format($sale->total_revenue, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-500">Belum ada transaksi penjualan tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection