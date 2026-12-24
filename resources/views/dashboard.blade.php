@extends('layouts.app')

@section('title', 'Dashboard Pengadaan')

@section('content')
<div class="space-y-8">

    {{-- Ringkasan Metrik Operasional --}}
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Anggaran Kas Tersedia</p>
            <p class="text-2xl font-semibold mt-2">Rp {{ number_format($user->available_cash_budget, 0, ',', '.') }}</p>
            <form method="POST" action="{{ route('dashboard.budget') }}" class="mt-3 flex items-center gap-2">
                @csrf
                @method('PATCH')
                <input type="number" name="available_cash_budget" value="{{ (int) $user->available_cash_budget }}" min="0"
                       class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-transparent px-2.5 py-1 text-xs">
                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-medium hover:bg-slate-200 dark:hover:bg-slate-700">
                    Ubah
                </button>
            </form>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Bahan Status Kritis</p>
            <p class="text-2xl font-semibold mt-2 {{ $criticalCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600' }}">
                {{ $criticalCount }} Bahan
            </p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Di bawah batas aman atau sisa kurang dari 2 hari</p>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Bahan Status Menipis</p>
            <p class="text-2xl font-semibold mt-2 text-amber-600 dark:text-amber-400">{{ $lowCount }} Bahan</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Estimasi ketahanan 2 sampai 4 hari</p>
        </div>

        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">Menunggu Persetujuan (HITL)</p>
            <p class="text-2xl font-semibold mt-2">{{ $pendingOrders->count() }} Draf PO</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Tertahan sampai disetujui oleh pemilik usaha</p>
        </div>
    </section>

    {{-- Panel Kontrol Agen AI --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2 mb-4">
            <div>
                <h2 class="text-lg font-semibold">Pusat Kontrol Agen AI RestockPilot</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Agen akan memeriksa stok, burn rate, resep menu, perbandingan harga supplier, masa simpan, dan batas kas secara otonom sebelum menyusun Draf PO.
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 self-start">
                Gemini Function Calling + HITL Gate
            </span>
        </div>

        <form method="POST" action="{{ route('agent.run') }}" onsubmit="handleAgentSubmit(this)" class="space-y-3">
            @csrf
            <div>
                <label for="scenario-prompt" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">
                    Instruksi Tambahan / Skenario Acara (Opsional — kosongkan untuk audit stok rutin)
                </label>
                <textarea id="scenario-prompt" name="scenario_prompt" rows="2"
                          placeholder="Contoh: Besok ada pesanan acara kampus 80 cup Es Kopi Susu Gula Aren, hitung kebutuhan bahannya dan siapkan draf PO dari supplier tercepat."
                          class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-transparent px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900 dark:focus:ring-slate-300">{{ old('scenario_prompt') }}</textarea>

                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-500 dark:text-slate-400">Skenario cepat:</span>
                    <button type="button" onclick="setScenario('')"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Audit Stok Rutin
                    </button>
                    <button type="button" onclick="setScenario('Besok ada pesanan acara kampus 80 cup Es Kopi Susu Gula Aren, hitung kebutuhan bahannya dan siapkan draf PO dari supplier tercepat.')"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Pesanan Acara 80 Cup
                    </button>
                    <button type="button" onclick="setScenario('Prioritaskan hanya bahan baku berstatus KRITIS dengan pengeluaran kas seminimal mungkin dan patuhi catatan penolakan saya sebelumnya.')"
                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Mode Hemat Kas
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button id="btn-run-agent" type="submit"
                        class="px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-sm font-medium hover:opacity-90 transition">
                    Jalankan Analisis Pengadaan Otonom
                </button>
                <span id="agent-loading" class="hidden text-sm text-slate-500 dark:text-slate-400">
                    Agen sedang memanggil tools database dan membandingkan supplier, mohon tunggu...
                </span>
            </div>
        </form>

        @if (session('agent_summary'))
            <div class="mt-5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Ringkasan Keputusan Agen AI</p>
                <div class="text-sm leading-relaxed text-justify whitespace-pre-line text-slate-800 dark:text-slate-200">{{ session('agent_summary') }}</div>
            </div>
        @endif
    </section>

    {{-- Antrean Persetujuan Human-in-the-Loop (HITL) --}}
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-semibold">Gerbang Persetujuan Manusia (Human-in-the-Loop)</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Tidak ada pengeluaran kas maupun dokumen PO yang sah sebelum Anda menyetujui atau menyesuaikan draf di bawah ini.
                </p>
            </div>
            <a href="{{ route('purchase-orders.index') }}" class="text-sm font-medium underline text-slate-700 dark:text-slate-300">
                Lihat Semua PO
            </a>
        </div>

        @forelse ($pendingOrders as $po)
            <div class="bg-white dark:bg-slate-900 border-2 border-amber-300 dark:border-amber-700/70 rounded-2xl p-6 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <span class="text-base font-semibold">{{ $po->po_number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                Menunggu Persetujuan Pemilik
                            </span>
                        </div>
                        <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
                            Supplier: <strong class="text-slate-900 dark:text-white">{{ $po->supplier->name }}</strong>
                            &bull; Estimasi kirim {{ $po->supplier->lead_time_days }} hari
                            &bull; WA: {{ $po->supplier->whatsapp_number }}
                        </p>
                    </div>
                    <div class="text-left sm:text-right">
                        <p class="text-xs text-slate-500 dark:text-slate-400">Estimasi Total Belanja</p>
                        <p class="text-xl font-semibold">Rp {{ number_format($po->total_cost, 0, ',', '.') }}</p>
                    </div>
                </div>

                {{-- Alasan Transparan Agen AI --}}
                <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Alasan &amp; Pertimbangan Agen AI</p>
                    <p class="text-sm leading-relaxed text-justify text-slate-700 dark:text-slate-300">{{ $po->ai_reasoning }}</p>
                </div>

                {{-- Form Edit & Approve --}}
                <form method="POST" action="{{ route('purchase-orders.approve', $po) }}" class="space-y-4">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500 dark:text-slate-400">
                                <tr>
                                    <th class="py-2 pr-4">Bahan Baku</th>
                                    <th class="py-2 px-3">Jumlah Pack (Bisa Diedit)</th>
                                    <th class="py-2 px-3">Total Isi Saat Ini</th>
                                    <th class="py-2 px-3 text-right">Harga / Pack</th>
                                    <th class="py-2 pl-3 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($po->items as $item)
                                    <tr>
                                        <td class="py-3 pr-4 font-medium">{{ $item->ingredient->name }}</td>
                                        <td class="py-3 px-3">
                                            <input type="number" name="items[{{ $item->id }}]" value="{{ $item->order_packs }}" min="1"
                                                   class="w-24 rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-2.5 py-1 text-sm">
                                        </td>
                                        <td class="py-3 px-3 text-slate-600 dark:text-slate-400">
                                            {{ number_format($item->total_base_qty, 0, ',', '.') }} {{ $item->ingredient->unit }}
                                        </td>
                                        <td class="py-3 px-3 text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="py-3 pl-3 text-right font-medium">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-end">
                        <div>
                            <label class="block text-xs font-medium text-slate-500 dark:text-slate-400 mb-1">
                                Catatan Persetujuan Pemilik (Opsional)
                            </label>
                            <input type="text" name="human_feedback"
                                   placeholder="Contoh: Jumlah susu dikurangi 1 pack karena kulkas terbatas"
                                   class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
                        </div>
                        <div class="flex flex-wrap gap-2 lg:justify-end">
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 transition">
                                Setujui &amp; Terbitkan PO Resmi
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Form Reject dengan Alasan --}}
                <form method="POST" action="{{ route('purchase-orders.reject', $po) }}"
                      class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="text" name="human_feedback" required
                           placeholder="Alasan penolakan (akan dibaca Agen AI agar menyesuaikan rekomendasi berikutnya)..."
                           class="flex-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-transparent px-3 py-2 text-sm">
                    <button type="submit"
                            class="px-4 py-2 rounded-xl border border-rose-300 dark:border-rose-800 text-rose-600 dark:text-rose-400 text-sm font-medium hover:bg-rose-50 dark:hover:bg-rose-950/40 transition">
                        Tolak Draf PO
                    </button>
                </form>
            </div>
        @empty
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 text-sm text-slate-500 dark:text-slate-400">
                Belum ada Draf PO yang menunggu persetujuan. Jalankan analisis Agen AI di atas untuk memeriksa kebutuhan stok usaha Anda.
            </div>
        @endforelse
    </section>

    {{-- Grid Bawah: Monitoring Stok & Jejak Aksi Agen AI --}}
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Monitoring Stok & Burn Rate --}}
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold">Status Stok &amp; Kecepatan Habis (7 Hari)</h2>
                <a href="{{ route('ingredients.index') }}" class="text-xs font-medium underline text-slate-600 dark:text-slate-400">Kelola Bahan</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-2 pr-3">Bahan Baku</th>
                            <th class="py-2 px-3 text-right">Stok</th>
                            <th class="py-2 px-3 text-right">Pemakaian / Hari</th>
                            <th class="py-2 px-3 text-right">Sisa Hari</th>
                            <th class="py-2 pl-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($analytics as $row)
                            <tr>
                                <td class="py-3 pr-3">
                                    <p class="font-medium">{{ $row['name'] }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Masa simpan {{ $row['shelf_life_days'] }} hari</p>
                                </td>
                                <td class="py-3 px-3 text-right">
                                    {{ number_format($row['current_stock'], 0, ',', '.') }} {{ $row['unit'] }}
                                </td>
                                <td class="py-3 px-3 text-right text-slate-600 dark:text-slate-400">
                                    {{ number_format($row['daily_burn_rate'], 1, ',', '.') }} {{ $row['unit'] }}
                                </td>
                                <td class="py-3 px-3 text-right">
                                    {{ $row['days_remaining'] !== null ? $row['days_remaining'] . ' hari' : 'Belum ada data' }}
                                </td>
                                <td class="py-3 pl-3 text-right">
                                    @php
                                        $badge = match($row['status']) {
                                            'KRITIS' => 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300',
                                            'MENIPIS' => 'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
                                            default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge }}">{{ $row['status'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-500">Belum ada bahan baku terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Jejak Tool Calling Terbaru (Audit Trail Ringkas) --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-semibold">Aktivitas Agen AI Terbaru</h2>
                <a href="{{ route('agent.logs') }}" class="text-xs font-medium underline text-slate-600 dark:text-slate-400">Detail Audit</a>
            </div>
            <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                @forelse ($recentLogs as $log)
                    <div class="border-l-2 border-slate-300 dark:border-slate-700 pl-3 py-0.5">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-800 dark:text-slate-200">
                                {{ $log->tool_name ?? $log->step_type }}
                            </span>
                            <span class="text-slate-400">{{ $log->created_at->format('H:i:s') }}</span>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1 leading-relaxed">{{ $log->summary }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada aktivitas agen tercatat.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Riwayat PO Terakhir yang Sudah Diproses --}}
    @if ($recentOrders->isNotEmpty())
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-semibold">Riwayat Keputusan PO Terakhir</h2>
            <a href="{{ route('purchase-orders.index') }}" class="text-xs font-medium underline text-slate-600 dark:text-slate-400">Selengkapnya</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-2 pr-3">No. PO</th>
                        <th class="py-2 px-3">Supplier</th>
                        <th class="py-2 px-3 text-right">Total</th>
                        <th class="py-2 px-3">Status</th>
                        <th class="py-2 pl-3 text-right">Aksi Pasca-Persetujuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($recentOrders as $po)
                        <tr>
                            <td class="py-3 pr-3 font-medium">{{ $po->po_number }}</td>
                            <td class="py-3 px-3">{{ $po->supplier->name }}</td>
                            <td class="py-3 px-3 text-right">Rp {{ number_format($po->total_cost, 0, ',', '.') }}</td>
                            <td class="py-3 px-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $po->status === 'APPROVED' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300' }}">
                                    {{ $po->status }}
                                </span>
                            </td>
                            <td class="py-3 pl-3 text-right space-x-2">
                                @if ($po->status === 'APPROVED')
                                    <a href="{{ route('purchase-orders.pdf', $po) }}"
                                       class="inline-block px-3 py-1 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-medium">
                                        Unduh PO PDF
                                    </a>
                                    @php
                                        $cleanWa = preg_replace('/[^0-9]/', '', $po->supplier->whatsapp_number);
                                        $waUrl = 'https://wa.me/' . $cleanWa . '?text=' . urlencode($po->whatsapp_draft ?? '');
                                    @endphp
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                                       class="inline-block px-3 py-1 rounded-lg border border-emerald-600 text-emerald-700 dark:text-emerald-400 text-xs font-medium">
                                        Kirim WhatsApp
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">{{ $po->human_feedback }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

</div>

<script>
    function setScenario(text) {
        const input = document.getElementById('scenario-prompt');
        if (input) {
            input.value = text;
            input.focus();
        }
    }

    function handleAgentSubmit(form) {
        const btn = document.getElementById('btn-run-agent');
        const loader = document.getElementById('agent-loading');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-60', 'cursor-not-allowed');
            btn.textContent = 'Agen AI Sedang Bekerja...';
        }
        if (loader) loader.classList.remove('hidden');
    }
</script>
@endsection