@extends('layouts.app')

@section('title', 'Supplier & Katalog Harga')

@section('content')
<div class="space-y-8">
    <div>
        <h1 class="text-xl font-semibold">Supplier &amp; Katalog Harga</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Catat daftar pemasok, lama pengiriman, dan rincian harga per pack agar Agen AI bisa membandingkan penawaran terbaik secara akurat.</p>
    </div>

    {{-- Form Tambah Supplier --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
        <h2 class="text-base font-semibold mb-4">Tambah Supplier Baru</h2>
        <form method="POST" action="{{ route('suppliers.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Nama Supplier</label>
                <input type="text" name="name" required placeholder="Contoh: Agen Kopi Nusantara"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Nomor WhatsApp</label>
                <input type="text" name="whatsapp_number" required placeholder="62812xxxx"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Estimasi Kirim (Hari)</label>
                <input type="number" min="0" name="lead_time_days" required value="1"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Catatan (Ongkir / Syarat)</label>
                <input type="text" name="notes" placeholder="Gratis ongkir area kampus"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-4 flex justify-end pt-1">
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-sm font-medium hover:opacity-90 transition">
                    Simpan Supplier
                </button>
            </div>
        </form>
    </section>

    {{-- Daftar Supplier & Katalog Item --}}
    <section class="space-y-5">
        @forelse ($suppliers as $supplier)
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
                    <div>
                        <h3 class="text-base font-semibold">{{ $supplier->name }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            WhatsApp: {{ $supplier->whatsapp_number }} &bull; Estimasi kirim: {{ $supplier->lead_time_days }} hari
                        </p>
                        @if ($supplier->notes)
                            <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">{{ $supplier->notes }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}"
                          onsubmit="return confirm('Hapus supplier {{ $supplier->name }} beserta katalognya?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 text-xs font-medium">
                            Hapus Supplier
                        </button>
                    </form>
                </div>

                {{-- Tabel Katalog Bahan di Supplier Ini --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="py-2 pr-3">Bahan Baku</th>
                                <th class="py-2 px-3 text-right">Harga / Pack</th>
                                <th class="py-2 px-3 text-right">Isi / Pack</th>
                                <th class="py-2 px-3 text-right">Harga / Satuan Dasar</th>
                                <th class="py-2 px-3 text-right">MOQ (Pack)</th>
                                <th class="py-2 pl-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse ($supplier->catalogItems as $item)
                                @php
                                    $unitCost = $item->pack_size > 0 ? $item->unit_price / $item->pack_size : $item->unit_price;
                                @endphp
                                <tr>
                                    <td class="py-2.5 pr-3 font-medium">{{ $item->ingredient->name }}</td>
                                    <td class="py-2.5 px-3 text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3 text-right">{{ number_format($item->pack_size, 0, ',', '.') }} {{ $item->ingredient->unit }}</td>
                                    <td class="py-2.5 px-3 text-right text-slate-500 dark:text-slate-400">
                                        Rp {{ number_format($unitCost, 2, ',', '.') }} / {{ $item->ingredient->unit }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right">{{ $item->min_order_qty }} pack</td>
                                    <td class="py-2.5 pl-3 text-right">
                                        <form method="POST" action="{{ route('suppliers.catalog.destroy', [$supplier, $item]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-600 dark:text-rose-400 hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-center text-xs text-slate-500">Belum ada harga katalog bahan untuk supplier ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Form Tambah / Update Harga Katalog --}}
                <form method="POST" action="{{ route('suppliers.catalog.store', $supplier) }}"
                      class="pt-4 border-t border-slate-200 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    @csrf
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Pilih Bahan Baku</label>
                        <select name="ingredient_id" required
                                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                            <option value="">Pilih bahan...</option>
                            @foreach ($ingredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Harga / Pack (Rp)</label>
                        <input type="number" min="1" name="unit_price" required placeholder="195000"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Isi / Pack (Satuan Dasar)</label>
                        <input type="number" step="0.01" min="1" name="pack_size" required placeholder="12000"
                               class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
                    </div>
                    <div class="flex gap-2 items-end">
                        <div class="flex-1">
                            <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">MOQ</label>
                            <input type="number" min="1" name="min_order_qty" required value="1"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
                        </div>
                        <button type="submit"
                                class="px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-medium whitespace-nowrap">
                            Simpan Harga
                        </button>
                    </div>
                </form>
            </div>
        @empty
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 text-sm text-slate-500">
                Belum ada supplier terdaftar.
            </div>
        @endforelse
    </section>
</div>
@endsection