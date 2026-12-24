<?php

namespace App\Http\Controllers;

use App\Models\AgentActionLog;
use App\Models\PurchaseOrder;
use App\Models\SupplierIngredient;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseOrderController extends Controller
{
    public function index()
    {
        $orders = PurchaseOrder::with(['supplier', 'items.ingredient'])
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        return view('purchase_orders.index', compact('orders'));
    }

    /**
     * GERBANG HUMAN-IN-THE-LOOP: Setujui atau Edit & Setujui Draf PO.
     * Baru pada titik inilah kas belanja dipotong dan dokumen PO resmi diterbitkan.
     */
    public function approve(Request $request, PurchaseOrder $purchaseOrder)
    {
        abort_if($purchaseOrder->user_id !== auth()->id(), 403);

        if ($purchaseOrder->status !== 'PENDING_APPROVAL') {
            return back()->with('error', 'PO ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'items' => 'nullable|array',
            'items.*' => 'integer|min:1',
            'human_feedback' => 'nullable|string|max:500',
        ]);

        $user = auth()->user();
        $purchaseOrder->load(['items.ingredient', 'supplier']);

        try {
            DB::transaction(function () use ($purchaseOrder, $user, $data) {
                $wasEdited = false;
                $newTotal = 0;

                foreach ($purchaseOrder->items as $item) {
                    $submittedPacks = isset($data['items'][$item->id])
                        ? (int) $data['items'][$item->id]
                        : (int) $item->order_packs;

                    if ($submittedPacks !== (int) $item->order_packs) {
                        $wasEdited = true;
                        $catalog = SupplierIngredient::where('supplier_id', $purchaseOrder->supplier_id)
                            ->where('ingredient_id', $item->ingredient_id)
                            ->first();

                        $packSize = $catalog ? (float) $catalog->pack_size : ($item->total_base_qty / max(1, $item->order_packs));
                        $subtotal = $submittedPacks * (float) $item->unit_price;

                        $item->update([
                            'order_packs' => $submittedPacks,
                            'total_base_qty' => $submittedPacks * $packSize,
                            'subtotal' => $subtotal,
                        ]);

                        $newTotal += $subtotal;
                    } else {
                        $newTotal += (float) $item->subtotal;
                    }
                }

                $user->refresh();
                if ((float) $user->available_cash_budget < $newTotal) {
                    throw new \RuntimeException('Anggaran kas tersedia tidak mencukupi untuk menyetujui PO sebesar Rp ' . number_format($newTotal, 0, ',', '.'));
                }

                // Jika pemilik mengubah jumlah, perbarui otomatis draf pesan WhatsApp agar akurat
                $whatsappDraft = $purchaseOrder->whatsapp_draft;
                if ($wasEdited || empty($whatsappDraft)) {
                    $lines = ["Halo {$purchaseOrder->supplier->name}, saya dari {$user->business_name} ingin melakukan pemesanan (No: {$purchaseOrder->po_number}):"];
                    foreach ($purchaseOrder->fresh('items.ingredient')->items as $it) {
                        $lines[] = "- {$it->ingredient->name}: {$it->order_packs} pack (total {$it->total_base_qty} {$it->ingredient->unit})";
                    }
                    $lines[] = 'Total estimasi: Rp ' . number_format($newTotal, 0, ',', '.') . '. Mohon konfirmasi ketersediaan dan pengiriman. Terima kasih.';
                    $whatsappDraft = implode("\n", $lines);
                }

                // 1. Kunci PO menjadi APPROVED
                $purchaseOrder->update([
                    'status' => 'APPROVED',
                    'total_cost' => $newTotal,
                    'whatsapp_draft' => $whatsappDraft,
                    'human_feedback' => $data['human_feedback'] ?? null,
                    'approved_at' => now(),
                ]);

                // 2. Potong anggaran kas usaha secara nyata
                $user->update([
                    'available_cash_budget' => (float) $user->available_cash_budget - $newTotal,
                ]);

                // 3. Catat ke Audit Trail HITL
                AgentActionLog::create([
                    'user_id' => $user->id,
                    'run_id' => (string) Str::uuid(),
                    'step_type' => $wasEdited ? 'HITL_EDITED_APPROVED' : 'HITL_APPROVED',
                    'tool_name' => 'finalize_po_and_record_expense',
                    'payload' => [
                        'po_number' => $purchaseOrder->po_number,
                        'total_cost' => $newTotal,
                        'was_edited' => $wasEdited,
                        'human_feedback' => $data['human_feedback'] ?? null,
                    ],
                    'summary' => ($wasEdited ? 'Pemilik mengubah & menyetujui ' : 'Pemilik menyetujui ')
                        . "PO {$purchaseOrder->po_number} senilai Rp " . number_format($newTotal, 0, ',', '.')
                        . '. Kas usaha diperbarui & dokumen PO PDF siap digunakan.',
                ]);
            });

            return back()->with('success', "PO {$purchaseOrder->po_number} disetujui! Anggaran kas telah dicatat dan dokumen PDF siap diunduh.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * GERBANG HUMAN-IN-THE-LOOP: Tolak Draf PO & simpan alasan untuk pembelajaran AI berikutnya.
     */
    public function reject(Request $request, PurchaseOrder $purchaseOrder)
    {
        abort_if($purchaseOrder->user_id !== auth()->id(), 403);

        if ($purchaseOrder->status !== 'PENDING_APPROVAL') {
            return back()->with('error', 'PO ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'human_feedback' => 'required|string|max:500',
        ]);

        $purchaseOrder->update([
            'status' => 'REJECTED',
            'human_feedback' => $data['human_feedback'],
        ]);

        AgentActionLog::create([
            'user_id' => auth()->id(),
            'run_id' => (string) Str::uuid(),
            'step_type' => 'HITL_REJECTED',
            'tool_name' => null,
            'payload' => [
                'po_number' => $purchaseOrder->po_number,
                'human_feedback' => $data['human_feedback'],
            ],
            'summary' => "Pemilik menolak Draf PO {$purchaseOrder->po_number}. Catatan disimpan untuk sesi AI berikutnya: \"{$data['human_feedback']}\"",
        ]);

        return back()->with('success', "Draf PO {$purchaseOrder->po_number} ditolak. Alasan Anda dicatat agar Agen AI menyesuaikan keputusan berikutnya.");
    }

    /**
     * Ekspor dokumen Purchase Order resmi ke PDF (hanya jika sudah APPROVED).
     */
    public function downloadPdf(PurchaseOrder $purchaseOrder)
    {
        abort_if($purchaseOrder->user_id !== auth()->id(), 403);

        if ($purchaseOrder->status !== 'APPROVED') {
            return back()->with('error', 'Dokumen PO PDF hanya dapat diterbitkan setelah disetujui pemilik (Human-in-the-Loop).');
        }

        $purchaseOrder->load(['user', 'supplier', 'items.ingredient']);

        $pdf = Pdf::loadView('pdf.purchase_order', [
            'po' => $purchaseOrder,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("{$purchaseOrder->po_number}.pdf");
    }
}