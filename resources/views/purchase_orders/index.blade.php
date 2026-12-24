@extends('layouts.app')

@section('title', 'Purchase Order')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Daftar Purchase Order (PO)</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Seluruh draf pengadaan dari Agen AI, persetujuan Human-in-the-Loop, dokumen PO PDF, dan draf pesan WhatsApp ke supplier.</p>
        </div>
        <a href="{{ route('dashboard') }}"
           class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-medium">
            Kembali ke Pusat Agen AI
        </a>
    </div>

    <div class="space-y-5">
        @forelse ($orders as $po)
            @php
                $badgeClass = match ($po->status) {
                    'APPROVED' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
                    'REJECTED' => 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
                    default => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
                };
            @endphp

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="text-base font-semibold">{{ $po->po_number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeClass }}">{{ $po->status }}</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Supplier: <strong class="text-slate-800 dark:text-slate-200">{{ $po->supplier->name }}</strong>
                            &bull; Dibuat {{ $po->created_at->format('d M Y H:i') }}
                            @if ($po->approved_at)
                                &bull; Disetujui {{ $po->approved_at->format('d M Y H:i') }}
                            @endif
                        </p>
                    </div>
                    <div class="text-left sm:text-right">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Total Pengadaan</p>
                        <p class="text-lg font-semibold">Rp {{ number_format($po->total_cost, 0, ',', '.') }}</p>
                    </div>
                </div>

                {{-- Rincian Item --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="py-2 pr-3">Bahan Baku</th>
                                <th class="py-2 px-3 text-right">Pack</th>
                                <th class="py-2 px-3 text-right">Total Isi</th>
                                <th class="py-2 px-3 text-right">Harga / Pack</th>
                                <th class="py-2 pl-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($po->items as $item)
                                <tr>
                                    <td class="py-2.5 pr-3 font-medium">{{ $item->ingredient->name }}</td>
                                    <td class="py-2.5 px-3 text-right">{{ $item->order_packs }}</td>
                                    <td class="py-2.5 px-3 text-right">{{ number_format($item->total_base_qty, 0, ',', '.') }} {{ $item->ingredient->unit }}</td>
                                    <td class="py-2.5 px-3 text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="py-2.5 pl-3 text-right font-medium">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Penalaran AI & Catatan Pemilik --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Analisis Agen AI</p>
                        <p class="text-sm leading-relaxed text-justify text-slate-700 dark:text-slate-300">{{ $po->ai_reasoning }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Draf Pesan WhatsApp</p>
                        <p class="text-xs leading-relaxed whitespace-pre-line text-slate-700 dark:text-slate-300">{{ $po->whatsapp_draft ?: '-' }}</p>
                    </div>
                </div>

                @if ($po->human_feedback)
                    <div class="text-xs rounded-lg border border-slate-200 dark:border-slate-800 px-3.5 py-2.5 text-slate-600 dark:text-slate-300">
                        <strong>Catatan Pemilik (HITL):</strong> {{ $po->human_feedback }}
                    </div>
                @endif

                {{-- Aksi Sesuai Status --}}
                <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                    @if ($po->status === 'PENDING_APPROVAL')
                        <a href="{{ route('dashboard') }}"
                           class="px-4 py-2 rounded-xl bg-amber-500 text-white text-xs font-medium hover:bg-amber-600">
                            Tinjau &amp; Proses di Dashboard HITL
                        </a>
                    @elseif ($po->status === 'APPROVED')
                        <a href="{{ route('purchase-orders.pdf', $po) }}"
                           class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-medium">
                            Unduh PO PDF
                        </a>
                        @php
                            $cleanWa = preg_replace('/[^0-9]/', '', $po->supplier->whatsapp_number);
                            $waUrl = 'https://wa.me/' . $cleanWa . '?text=' . urlencode($po->whatsapp_draft ?? '');
                        @endphp
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                           class="px-4 py-2 rounded-xl border border-emerald-600 text-emerald-700 dark:text-emerald-400 text-xs font-medium">
                            Buka Draf di WhatsApp
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 text-sm text-slate-500">
                Belum ada Purchase Order yang dibuat.
            </div>
        @endforelse
    </div>
</div>
@endsection