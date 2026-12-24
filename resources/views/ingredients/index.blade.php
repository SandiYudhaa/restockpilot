@extends('layouts.app')

@section('title', 'Bahan Baku')

@section('content')
<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-xl font-semibold">Manajemen Bahan Baku</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Kelola stok terkini, batas minimum peringatan, dan masa simpan agar Agen AI mencegah kelebihan belanja.</p>
        </div>
    </div>

    {{-- Form Tambah Bahan Baku --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
        <h2 class="text-base font-semibold mb-4">Tambah Bahan Baku Baru</h2>
        <form method="POST" action="{{ route('ingredients.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            @csrf
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Nama Bahan</label>
                <input type="text" name="name" required placeholder="Contoh: Susu Oat Barista"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Satuan Dasar</label>
                <input type="text" name="unit" required placeholder="ml / gram / pcs"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Stok Saat Ini</label>
                <input type="number" step="0.01" min="0" name="current_stock" required value="0"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Batas Minimum</label>
                <input type="number" step="0.01" min="0" name="min_threshold" required value="0"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">Masa Simpan (Hari)</label>
                <input type="number" min="1" name="shelf_life_days" required value="7"
                       class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-6 flex justify-end pt-1">
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-sm font-medium hover:opacity-90 transition">
                    Simpan Bahan Baku
                </button>
            </div>
        </form>
    </section>

    {{-- Daftar & Edit Cepat Bahan Baku --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
        <h2 class="text-base font-semibold mb-4">Daftar Bahan Baku ({{ $ingredients->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-2 pr-3">Nama Bahan</th>
                        <th class="py-2 px-2">Satuan</th>
                        <th class="py-2 px-2">Stok</th>
                        <th class="py-2 px-2">Batas Min</th>
                        <th class="py-2 px-2">Masa Simpan (Hari)</th>
                        <th class="py-2 pl-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($ingredients as$ing)
                        @php $formId = 'update-ing-' .$ing->id; @endphp
                        <tr>
                            <td class="py-3 pr-3">
                                <input form="{{ $formId }}" type="text" name="name" value="{{ $ing->name }}" required
                                       class="w-full min-w-[160px] rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent px-2.5 py-1.5 text-sm">
                            </td>
                            <td class="py-3 px-2">
                                <input form="{{ $formId }}" type="text" name="unit" value="{{ $ing->unit }}" required
                                       class="w-20 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent px-2.5 py-1.5 text-sm">
                            </td>
                            <td class="py-3 px-2">
                                <input form="{{ $formId }}" type="number" step="0.01" min="0" name="current_stock" value="{{ (float) $ing->current_stock }}" required
                                       class="w-28 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent px-2.5 py-1.5 text-sm">
                            </td>
                            <td class="py-3 px-2">
                                <input form="{{ $formId }}" type="number" step="0.01" min="0" name="min_threshold" value="{{ (float) $ing->min_threshold }}" required
                                       class="w-28 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent px-2.5 py-1.5 text-sm">
                            </td>
                            <td class="py-3 px-2">
                                <input form="{{ $formId }}" type="number" min="1" name="shelf_life_days" value="{{ $ing->shelf_life_days }}" required
                                       class="w-20 rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent px-2.5 py-1.5 text-sm">
                            </td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap">
                                <form id="{{ $formId }}" method="POST" action="{{ route('ingredients.update', $ing) }}" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-medium">
                                        Perbarui
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('ingredients.destroy', $ing) }}" class="inline ml-1"
                                      onsubmit="return confirm('Hapus bahan baku {{ $ing->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 text-xs font-medium">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-500">Belum ada data bahan baku. Tambahkan bahan pertama Anda di form atas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection