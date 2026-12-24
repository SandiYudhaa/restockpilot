<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $po->po_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; margin: 24px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; color: #0f172a; margin: 0; }
        .subtitle { font-size: 11px; color: #475569; margin-top: 4px; }
        .meta-table { width: 100%; margin-bottom: 18px; }
        .meta-table td { vertical-align: top; padding: 3px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        table.items th { background-color: #f1f5f9; font-weight: bold; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; background-color: #f8fafc; }
        .box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px; margin-top: 16px; border-radius: 4px; }
        .footer { margin-top: 32px; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">PURCHASE ORDER (PO)</p>
        <p class="subtitle">{{ $po->user->business_name }} &bull; Diterbitkan melalui RestockPilot (Terverifikasi Human-in-the-Loop)</p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 55%;">
                <strong>Kepada Supplier:</strong><br>
                {{ $po->supplier->name }}<br>
                WhatsApp: {{ $po->supplier->whatsapp_number }}<br>
                Estimasi Kirim: {{ $po->supplier->lead_time_days }} hari
            </td>
            <td style="width: 45%;">
                <strong>No. PO:</strong> {{ $po->po_number }}<br>
                <strong>Status:</strong> DISETUJUI (APPROVED)<br>
                <strong>Tanggal Disetujui:</strong> {{ optional($po->approved_at)->format('d M Y H:i') }} WIB<br>
                <strong>Pemesan:</strong> {{ $po->user->name }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Bahan Baku</th>
                <th class="text-right">Jumlah Pack</th>
                <th class="text-right">Total Isi</th>
                <th class="text-right">Harga / Pack</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($po->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->ingredient->name }}</td>
                    <td class="text-right">{{ $item->order_packs }}</td>
                    <td class="text-right">{{ number_format($item->total_base_qty, 0, ',', '.') }} {{ $item->ingredient->unit }}</td>
                    <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL ESTIMASI PENGADAAN</td>
                <td class="text-right">Rp {{ number_format($po->total_cost, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="box">
        <strong>Ringkasan Analisis Agen AI:</strong><br>
        {{ $po->ai_reasoning }}
        @if ($po->human_feedback)
            <br><br><strong>Catatan Persetujuan Pemilik:</strong><br>
            {{ $po->human_feedback }}
        @endif
    </div>

    <div class="footer">
        Dokumen ini disusun secara otonom oleh Agen AI RestockPilot dan disahkan secara eksplisit oleh pemilik usaha pada {{ optional($po->approved_at)->format('d/m/Y H:i') }} WIB.
    </div>
</body>
</html>