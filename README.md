# RestockPilot — Agen Pengadaan Bahan Baku Otonom untuk UMKM F&B

**RestockPilot** adalah aplikasi web manajemen inventaris dan pengadaan bahan baku berbasis **Autonomous AI Agent** (Google Gemini Function Calling) yang dirancang khusus untuk UMKM Food & Beverage (F&B).

Berbeda dari *chatbot* konvensional yang hanya memberi saran teks, RestockPilot mengeksekusi alur penalaran *multi-step* langsung terhadap basis data operasional (stok, resep menu, kecepatan konsumsi harian, katalog harga lintas supplier, masa simpan bahan, serta batas anggaran kas) dan mengunci setiap eksekusi finansial di belakang gerbang **Human-in-the-Loop (HITL)**.

---

## Masalah yang Diselesaikan

Pemilik UMKM F&B harian (kedai kopi, kantin kampus, warung makan) menghadapi tiga risiko utama dalam belanja bahan baku:
1. **Kehabisan stok mendadak (*stockout*)** saat lonjakan pesanan atau acara mendadak karena pemakaian bahan per resep tidak terpantau.
2. **Kerugian bahan kedaluwarsa (*spoilage*)** akibat membeli terlalu banyak demi mengejar harga grosir tanpa memperhitungkan masa simpan (*shelf life*).
3. **Salah pilih supplier & kebocoran kas**, karena sulit membandingkan harga per satuan dasar, Minimal Order Quantity (MOQ), dan estimasi waktu kirim (*lead time*) secara cepat.

---

## Arsitektur Agen AI & Keamanan

RestockPilot mengimplementasikan pola **Agentic Tool-Calling Loop** menggunakan Gemini API (`gemini-3.5-flash-lite`) dengan validasi deterministik di sisi backend.

### 5 Tool Otonom Database (Gemini Function Calling)

| Tool Name | Fungsi Operasional | Sumber Data |
| :--- | :--- | :--- |
| `get_inventory_and_burn_rate` | Memindai stok terkini, menghitung rata-rata pemakaian harian (*burn rate* 7 hari), estimasi sisa hari, dan masa simpan bahan. | `ingredients`, `sales_transactions`, `menu_recipes` |
| `calculate_event_ingredients` | Memecah target pesanan acara/menu khusus (*Bill of Materials*) menjadi kebutuhan dan kekurangan tiap bahan baku. | `menus`, `menu_recipes`, `ingredients` |
| `check_cash_budget` | Mengecek sisa anggaran kas belanja, total Draf PO tertunda, dan riwayat catatan penolakan pemilik (*human feedback*) agar agen beradaptasi. | `users`, `purchase_orders` |
| `compare_suppliers_for_items` | Membandingkan harga per pack, harga per satuan dasar, MOQ, dan *lead time* kirim di seluruh supplier terdaftar. | `suppliers`, `supplier_ingredients` |
| `create_draft_purchase_order` | Menyusun Draf PO (`PENDING_APPROVAL`) beserta alasan transparan (*AI reasoning*) dan draf pesan WhatsApp ke supplier. | `purchase_orders`, `purchase_order_items` |

### Jaminan Anti-Halusinasi & Human-in-the-Loop (HITL)

* **Zero Price Hallucination:** Seluruh harga pack, MOQ, subtotal, dan total biaya dihitung ulang oleh backend Laravel langsung dari tabel `supplier_ingredients` MySQL—bukan dari angka teks keluaran LLM.
* **Hard Budget Guardrail:** Backend menolak pembuatan Draf PO apabila akumulasi total pesanan melebihi `available_cash_budget` milik usaha.
* **Human-in-the-Loop Gate:** Agen AI hanya diizinkan membuat draf berstatus `PENDING_APPROVAL`. Kas usaha baru dipotong dan dokumen resmi (PO PDF + tautan WhatsApp) baru diterbitkan setelah pemilik menekan **Setujui & Terbitkan PO Resmi** (atau mengubah jumlah pack terlebih dahulu).
* **Full Audit Trail:** Setiap inisiasi sesi, pemanggilan tool beserta argumen/hasil JSON, keputusan AI, serta aksi persetujuan/penolakan pemilik direkam di tabel `agent_action_logs`.

---

## Fitur Utama

* **Multi-Tenant UMKM:** Pemilik usaha dapat mendaftar akun sendiri dengan batas kas, bahan baku, supplier, dan menu yang terisolasi per akun.
* **Auto-Deduct Inventory:** Pencatatan transaksi penjualan otomatis memotong stok bahan baku sesuai takaran resep dan memperbarui *burn rate*.
* **Pusat Kontrol Agen AI:** Mendukung audit stok rutin maupun simulasi skenario acara khusus melalui instruksi bahasa alami dan tombol skenario cepat.
* **Persetujuan HITL Interaktif:** Pemilik dapat meninjau alasan agen, mengedit jumlah pack langsung di kartu persetujuan, menyetujui, atau menolak disertai alasan yang dibaca ulang agen pada sesi berikutnya.
* **Ekspor PO PDF & Draf WhatsApp:** Penerbitan dokumen Purchase Order PDF resmi (DomPDF) dan draf pesan pemesanan WhatsApp siap kirim ke nomor supplier.
* **Audit Trail Transparan:** Inspeksi kronologis setiap langkah penalaran dan *payload* JSON tool calling.
* **Antarmuka Responsif & Tema Gelap/Terang:** Desain minimalis yang nyaman digunakan di desktop maupun perangkat seluler.

---

## Teknologi yang Digunakan

* **Backend & Web Framework:** Laravel 12 (PHP 8.2+)
* **Database:** MySQL (basis data relasional operasional & audit trail)
* **AI Model & Orchestration:** Google Gemini API (`gemini-3.5-flash-lite`) dengan *Native Multi-Step Function Calling*
* **PDF Generator:** `barryvdh/laravel-dompdf`
* **Frontend:** Blade Templates + Tailwind CSS (Mode Gelap & Terang)

---

## Panduan Instalasi Lokal

1. **Clone repositori dan masuk ke direktori proyek:**
   ```bash
   git clone [https://github.com/SandiYudhaa/restockpilot.git](https://github.com/SandiYudhaa/restockpilot.git)
   cd restockpilot