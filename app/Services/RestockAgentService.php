<?php

namespace App\Services;

use App\Models\AgentActionLog;
use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\SupplierIngredient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class RestockAgentService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Menjalankan loop otonom Agen AI dengan Gemini Function Calling.
     */
    public function runProcurementAnalysis(User $user, ?string $scenarioPrompt = null): array
    {
        // Cegah timeout PHP saat agen melakukan beberapa putaran pemanggilan tool
        @set_time_limit(120);

        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model', 'gemini-3.5-flash-lite');

        if (empty($apiKey)) {
            throw new RuntimeException('GEMINI_API_KEY belum diisi di file .env.');
        }

        $runId = (string) Str::uuid();
        $createdPoIds = [];

        $userGoal = trim((string) $scenarioPrompt);
        if ($userGoal === '') {
            $userGoal = 'Lakukan audit stok dan kecepatan pemakaian bahan baku saat ini. Jika ada bahan yang KRITIS atau MENIPIS, bandingkan supplier, pastikan sesuai anggaran kas, lalu buat draf Purchase Order (PO) untuk saya tinjau.';
        }

        $this->logStep(
            $user->id,
            $runId,
            'RUN_STARTED',
            null,
            ['scenario' => $userGoal],
            'Memulai sesi analisis pengadaan otonom: ' . Str::limit($userGoal, 140)
        );

        $systemPrompt = <<<PROMPT
Anda adalah RestockPilot, Agen AI Pengadaan Bahan Baku Otonom untuk UMKM F&B "{$user->business_name}".

ATURAN WAJIB KERJA AGEN:
1. Jangan pernah menebak data stok, resep, harga supplier, atau anggaran kas. WAJIB panggil tools yang tersedia terlebih dahulu.
2. Urutan kerja standar:
   - Panggil `get_inventory_and_burn_rate` untuk melihat stok terkini, kecepatan habis per hari, dan masa simpan (shelf_life_days).
   - Jika pemilik menyebut target pesanan/event/menu tertentu, WAJIB panggil `calculate_event_ingredients` untuk memecah resep menu menjadi kebutuhan bahan.
   - Panggil `check_cash_budget` untuk memeriksa sisa kas belanja dan membaca catatan feedback penolakan pemilik sebelumnya (patuhi preferensi pemilik!).
   - Panggil `compare_suppliers_for_items` untuk bahan-bahan yang perlu direstok. Pertimbangkan harga per unit dasar, MOQ (min_order_qty), lama kirim (lead_time_days), dan masa simpan bahan agar tidak basi/over-order.
   - Jika memang ada bahan yang perlu dipesan, panggil `create_draft_purchase_order` (bisa lebih dari 1 kali jika perlu dibagi ke beberapa supplier berbeda). Pastikan total estimasi seluruh draf PO TIDAK melebihi sisa kas yang tersedia.
3. PRINSIP HUMAN-IN-THE-LOOP (HITL):
   - Anda hanya boleh membuat DRAF PO berstatus PENDING_APPROVAL.
   - Anda tidak boleh memotong kas atau mengirim pesanan ke supplier secara langsung.
4. Di jawaban akhir, tulis ringkasan singkat, konkret, dan jelas dalam Bahasa Indonesia mengenai temuan stok, keputusan pemilihan supplier, dan draf PO yang siap disetujui pemilik.
5. FORMAT TEKS WAJIB: Tulis jawaban akhir maupun `ai_reasoning` dalam teks polos yang rapi dengan paragraf atau poin strip (-). DILARANG menggunakan simbol Markdown seperti ###, **, __, ---, atau emoji.
PROMPT;

        $contents = [
            [
                'role' => 'user',
                'parts' => [
                    ['text' => $userGoal],
                ],
            ],
        ];

        $maxIterations = 8;
        $finalSummary = 'Analisis selesai dijalankan.';

        for ($step = 1; $step <= $maxIterations; $step++) {
            $response = Http::connectTimeout(20)
                ->timeout(60)
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                ])
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => $contents,
                    'tools' => [
                        ['functionDeclarations' => $this->getToolDeclarations()],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.2,
                    ],
                ]);

            if ($response->failed()) {
                $errorMsg = $response->json('error.message') ?? $response->body();
                $this->logStep($user->id, $runId, 'AGENT_ERROR', null, ['status' => $response->status()], 'Gagal menghubungi Gemini API: ' . Str::limit($errorMsg, 200));
                throw new RuntimeException('Gemini API Error: ' . $errorMsg);
            }

            $candidate = $response->json('candidates.0');
            $modelContent = $candidate['content'] ?? null;

            if (! $modelContent || empty($modelContent['parts'])) {
                break;
            }

            $functionCalls = [];
            $textParts = [];

            foreach ($modelContent['parts'] as &$part) {
                if (isset($part['functionCall'])) {
                    $rawArgs = $part['functionCall']['args'] ?? [];
                    $functionCalls[] = [
                        'name' => $part['functionCall']['name'],
                        'args' => is_array($rawArgs) ? $rawArgs : [],
                    ];

                    // Pastikan args kosong dikirim balik ke Gemini sebagai JSON object {}, bukan list []
                    if (empty($rawArgs)) {
                        $part['functionCall']['args'] = new \stdClass();
                    }
                } elseif (isset($part['text'])) {
                    $textParts[] = $part['text'];
                }
            }
            unset($part);

            // Simpan turn model secara utuh agar thoughtSignature & functionCall tetap sinkron
            $contents[] = $modelContent;

            // Jika tidak ada lagi tool yang dipanggil, berarti AI sudah memberikan keputusan akhir
            if (empty($functionCalls)) {
                $rawSummary = trim(implode("\n", $textParts));
                $finalSummary = $rawSummary !== '' ? $this->cleanPlainText($rawSummary) : $finalSummary;

                $this->logStep(
                    $user->id,
                    $runId,
                    'AI_DECISION',
                    null,
                    ['created_po_ids' => $createdPoIds],
                    Str::limit($finalSummary, 1000)
                );
                break;
            }

            // Eksekusi setiap tool yang diminta oleh Gemini
            $functionResponseParts = [];

            foreach ($functionCalls as $call) {
                $toolName = $call['name'];
                $toolArgs = $call['args'] ?? [];

                $toolResult = $this->executeTool($user, $runId, $toolName, $toolArgs, $createdPoIds);

                $functionResponseParts[] = [
                    'functionResponse' => [
                        'name' => $toolName,
                        'response' => [
                            'result' => $toolResult,
                        ],
                    ],
                ];
            }

            // Kirim hasil seluruh tool kembali ke Gemini untuk penalaran tahap berikutnya
            $contents[] = [
                'role' => 'user',
                'parts' => $functionResponseParts,
            ];
        }

        return [
            'run_id' => $runId,
            'summary' => $finalSummary,
            'created_po_ids' => $createdPoIds,
        ];
    }

    /**
     * Definisi skema 5 Tool yang dikenali oleh Gemini Function Calling.
     */
    protected function getToolDeclarations(): array
    {
        return [
            [
                'name' => 'get_inventory_and_burn_rate',
                'description' => 'Membaca seluruh stok bahan baku saat ini, batas minimum, masa simpan (shelf_life_days), kecepatan pemakaian harian (burn rate), estimasi hari tersisa, dan status (KRITIS/MENIPIS/AMAN).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'lookback_days' => [
                            'type' => 'INTEGER',
                            'description' => 'Jumlah hari ke belakang untuk menghitung rata-rata pemakaian (default 7).',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'calculate_event_ingredients',
                'description' => 'Menghitung total bahan baku yang dibutuhkan berdasarkan resep (Bill of Materials) untuk pesanan khusus atau target penjualan menu tertentu.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'menu_name' => [
                            'type' => 'STRING',
                            'description' => 'Nama menu atau kata kunci nama menu (misal: Es Kopi Susu).',
                        ],
                        'target_quantity' => [
                            'type' => 'INTEGER',
                            'description' => 'Jumlah porsi/cup yang ditargetkan.',
                        ],
                    ],
                    'required' => ['menu_name', 'target_quantity'],
                ],
            ],
            [
                'name' => 'check_cash_budget',
                'description' => 'Memeriksa sisa anggaran kas belanja pemilik UMKM, total draf PO yang masih menunggu persetujuan, serta catatan penolakan/preferensi pemilik (human_feedback) sebelumnya.',
            ],
            [
                'name' => 'compare_suppliers_for_items',
                'description' => 'Membandingkan daftar supplier, harga per pack, ukuran pack, harga per unit dasar, MOQ (minimal order), lama kirim (lead_time_days), dan catatan ongkir untuk daftar ingredient_id tertentu.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'ingredient_ids' => [
                            'type' => 'ARRAY',
                            'description' => 'Daftar ID bahan baku (ingredient_id) yang ingin dibandingkan supplier-nya.',
                            'items' => [
                                'type' => 'INTEGER',
                            ],
                        ],
                    ],
                    'required' => ['ingredient_ids'],
                ],
            ],
            [
                'name' => 'create_draft_purchase_order',
                'description' => 'Membuat DRAF Purchase Order (status PENDING_APPROVAL) untuk satu supplier tertentu. Aksi ini tidak langsung memotong kas dan akan menunggu persetujuan manusia (Human-in-the-Loop).',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'supplier_id' => [
                            'type' => 'INTEGER',
                            'description' => 'ID supplier terpilih dari hasil compare_suppliers_for_items.',
                        ],
                        'items' => [
                            'type' => 'ARRAY',
                            'description' => 'Daftar bahan baku yang dipesan ke supplier ini.',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'ingredient_id' => [
                                        'type' => 'INTEGER',
                                        'description' => 'ID bahan baku.',
                                    ],
                                    'order_packs' => [
                                        'type' => 'INTEGER',
                                        'description' => 'Jumlah pack yang dipesan (wajib memenuhi minimal MOQ supplier).',
                                    ],
                                ],
                                'required' => ['ingredient_id', 'order_packs'],
                            ],
                        ],
                        'ai_reasoning' => [
                            'type' => 'STRING',
                            'description' => 'Penjelasan transparan dalam Bahasa Indonesia teks polos tanpa Markdown: kenapa bahan ini harus dibeli, kenapa memilih supplier ini (harga/kecepatan kirim/MOQ), dan bagaimana jumlahnya aman dari kedaluwarsa & anggaran.',
                        ],
                        'whatsapp_draft' => [
                            'type' => 'STRING',
                            'description' => 'Draf pesan WhatsApp sopan dan siap kirim ke supplier berisi daftar item, jumlah pack, dan nama usaha.',
                        ],
                    ],
                    'required' => ['supplier_id', 'items', 'ai_reasoning', 'whatsapp_draft'],
                ],
            ],
        ];
    }

    /**
     * Dispatcher eksekusi nyata ke database MySQL + pencatatan Audit Trail.
     */
    protected function executeTool(User $user, string $runId, string $toolName, array $args, array &$createdPoIds): array
    {
        $result = match ($toolName) {
            'get_inventory_and_burn_rate' => $this->toolGetInventory($user, $args),
            'calculate_event_ingredients' => $this->toolCalculateEventIngredients($user, $args),
            'check_cash_budget' => $this->toolCheckCashBudget($user),
            'compare_suppliers_for_items' => $this->toolCompareSuppliers($user, $args),
            'create_draft_purchase_order' => $this->toolCreateDraftPO($user, $args, $createdPoIds),
            default => ['error' => "Tool '{$toolName}' tidak dikenali."],
        };

        $summary = match ($toolName) {
            'get_inventory_and_burn_rate' => 'Memindai ' . count($result['ingredients'] ?? []) . ' bahan baku dan menghitung burn rate harian.',
            'calculate_event_ingredients' => 'Menghitung kebutuhan resep untuk menu "' . ($args['menu_name'] ?? '-') . '" sebanyak ' . ($args['target_quantity'] ?? 0) . ' porsi.',
            'check_cash_budget' => 'Memeriksa batas kas tersedia Rp ' . number_format($result['available_cash_budget'] ?? 0, 0, ',', '.') . ' dan riwayat feedback pemilik.',
            'compare_suppliers_for_items' => 'Membandingkan penawaran supplier untuk ' . count($args['ingredient_ids'] ?? []) . ' bahan baku.',
            'create_draft_purchase_order' => isset($result['po_number'])
                ? "Menyusun Draf PO {$result['po_number']} (Rp " . number_format($result['total_cost'], 0, ',', '.') . ') — Menunggu Persetujuan Manusia (HITL).'
                : 'Gagal membuat draf PO: ' . ($result['error'] ?? 'Kesalahan validasi.'),
            default => "Menjalankan tool {$toolName}.",
        };

        $this->logStep(
            $user->id,
            $runId,
            'TOOL_CALL',
            $toolName,
            ['args' => $args, 'result' => $result],
            $summary
        );

        return $result;
    }

    protected function toolGetInventory(User $user, array $args): array
    {
        $lookback = max(1, (int) ($args['lookback_days'] ?? 7));
        $analytics = $this->inventoryService->getInventoryAnalytics($user->id, $lookback);

        return [
            'lookback_days' => $lookback,
            'ingredients' => $analytics,
        ];
    }

    protected function toolCalculateEventIngredients(User $user, array $args): array
    {
        $menuName = trim((string) ($args['menu_name'] ?? ''));
        $qty = max(1, (int) ($args['target_quantity'] ?? 1));

        $menus = Menu::with('recipes.ingredient')
            ->where('user_id', $user->id)
            ->get();

        $matchedMenu = $menus->first(fn ($m) => stripos($m->name, $menuName) !== false);

        if (! $matchedMenu) {
            return [
                'found' => false,
                'message' => "Menu '{$menuName}' tidak ditemukan.",
                'available_menus' => $menus->pluck('name')->values()->all(),
            ];
        }

        $requirements = [];
        foreach ($matchedMenu->recipes as $recipe) {
            $ing = $recipe->ingredient;
            $needed = round($recipe->quantity_needed * $qty, 2);
            $shortfall = max(0, round($needed - $ing->current_stock, 2));

            $requirements[] = [
                'ingredient_id' => $ing->id,
                'ingredient_name' => $ing->name,
                'unit' => $ing->unit,
                'needed_for_event' => $needed,
                'current_stock' => (float) $ing->current_stock,
                'shortfall' => $shortfall,
            ];
        }

        return [
            'found' => true,
            'menu_id' => $matchedMenu->id,
            'menu_name' => $matchedMenu->name,
            'target_quantity' => $qty,
            'requirements' => $requirements,
        ];
    }

    protected function toolCheckCashBudget(User $user): array
    {
        $user->refresh();

        $pendingTotal = (float) PurchaseOrder::where('user_id', $user->id)
            ->where('status', 'PENDING_APPROVAL')
            ->sum('total_cost');

        $recentFeedback = PurchaseOrder::with('supplier')
            ->where('user_id', $user->id)
            ->whereNotNull('human_feedback')
            ->where('human_feedback', '!=', '')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($po) => [
                'po_number' => $po->po_number,
                'status' => $po->status,
                'supplier' => $po->supplier->name ?? '-',
                'feedback' => $po->human_feedback,
            ])
            ->all();

        return [
            'available_cash_budget' => (float) $user->available_cash_budget,
            'pending_draft_po_total' => $pendingTotal,
            'effective_remaining_budget' => max(0, (float) $user->available_cash_budget - $pendingTotal),
            'recent_human_feedback' => $recentFeedback,
        ];
    }

    protected function toolCompareSuppliers(User $user, array $args): array
    {
        $ingredientIds = array_map('intval', $args['ingredient_ids'] ?? []);

        $ingredients = Ingredient::where('user_id', $user->id)
            ->whereIn('id', $ingredientIds)
            ->get()
            ->keyBy('id');

        $offers = SupplierIngredient::with(['supplier', 'ingredient'])
            ->whereIn('ingredient_id', $ingredients->keys())
            ->whereHas('supplier', fn ($q) => $q->where('user_id', $user->id))
            ->get();

        $comparison = [];
        foreach ($ingredients as $ingId => $ing) {
            $ingOffers = $offers->where('ingredient_id', $ingId)->map(function ($item) {
                $pricePerBaseUnit = $item->pack_size > 0
                    ? round($item->unit_price / $item->pack_size, 4)
                    : (float) $item->unit_price;

                return [
                    'supplier_id' => $item->supplier_id,
                    'supplier_name' => $item->supplier->name,
                    'whatsapp_number' => $item->supplier->whatsapp_number,
                    'lead_time_days' => (int) $item->supplier->lead_time_days,
                    'supplier_notes' => $item->supplier->notes,
                    'unit_price_per_pack' => (float) $item->unit_price,
                    'pack_size' => (float) $item->pack_size,
                    'price_per_base_unit' => $pricePerBaseUnit,
                    'min_order_qty_packs' => (int) $item->min_order_qty,
                ];
            })->sortBy('price_per_base_unit')->values()->all();

            $comparison[] = [
                'ingredient_id' => $ing->id,
                'ingredient_name' => $ing->name,
                'unit' => $ing->unit,
                'offers' => $ingOffers,
            ];
        }

        return ['comparisons' => $comparison];
    }

    protected function toolCreateDraftPO(User $user, array $args, array &$createdPoIds): array
    {
        $supplier = Supplier::where('user_id', $user->id)
            ->find((int) ($args['supplier_id'] ?? 0));

        if (! $supplier) {
            return ['error' => 'Supplier tidak ditemukan untuk usaha ini.'];
        }

        $requestedItems = $args['items'] ?? [];
        if (empty($requestedItems)) {
            return ['error' => 'Daftar item pesanan tidak boleh kosong.'];
        }

        $validatedItems = [];
        $totalCost = 0;

        foreach ($requestedItems as $reqItem) {
            $ingId = (int) ($reqItem['ingredient_id'] ?? 0);
            $packs = (int) ($reqItem['order_packs'] ?? 0);

            if ($packs <= 0) {
                continue;
            }

            $catalog = SupplierIngredient::with('ingredient')
                ->where('supplier_id', $supplier->id)
                ->where('ingredient_id', $ingId)
                ->first();

            if (! $catalog || $catalog->ingredient->user_id !== $user->id) {
                return ['error' => "Bahan ID {$ingId} tidak tersedia di katalog supplier {$supplier->name}."];
            }

            // Pastikan jumlah pack memenuhi minimal MOQ dari database
            $finalPacks = max($packs, (int) $catalog->min_order_qty);
            $subtotal = $finalPacks * (float) $catalog->unit_price;
            $totalCost += $subtotal;

            $validatedItems[] = [
                'ingredient_id' => $ingId,
                'ingredient_name' => $catalog->ingredient->name,
                'order_packs' => $finalPacks,
                'total_base_qty' => $finalPacks * (float) $catalog->pack_size,
                'unit_price' => (float) $catalog->unit_price,
                'subtotal' => $subtotal,
            ];
        }

        if (empty($validatedItems)) {
            return ['error' => 'Tidak ada item valid yang bisa diproses ke PO.'];
        }

        // Validasi keras batas anggaran kas
        $user->refresh();
        $pendingTotal = (float) PurchaseOrder::where('user_id', $user->id)
            ->where('status', 'PENDING_APPROVAL')
            ->sum('total_cost');

        if (($pendingTotal + $totalCost) > (float) $user->available_cash_budget) {
            return [
                'error' => 'Total biaya PO melebihi sisa anggaran kas. Kurangi jumlah pack atau prioritaskan bahan paling kritis.',
                'requested_total' => $totalCost,
                'remaining_budget' => max(0, (float) $user->available_cash_budget - $pendingTotal),
            ];
        }

        $po = DB::transaction(function () use ($user, $supplier, $validatedItems, $totalCost, $args) {
            $poNumber = 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            $reasoning = $this->cleanPlainText((string) ($args['ai_reasoning'] ?? 'Disusun otomatis oleh RestockPilot berdasarkan analisis stok dan supplier.'));

            $po = PurchaseOrder::create([
                'user_id' => $user->id,
                'supplier_id' => $supplier->id,
                'po_number' => $poNumber,
                'status' => 'PENDING_APPROVAL',
                'total_cost' => $totalCost,
                'ai_reasoning' => $reasoning,
                'whatsapp_draft' => (string) ($args['whatsapp_draft'] ?? ''),
            ]);

            foreach ($validatedItems as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'ingredient_id' => $item['ingredient_id'],
                    'order_packs' => $item['order_packs'],
                    'total_base_qty' => $item['total_base_qty'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            return $po;
        });

        $createdPoIds[] = $po->id;

        return [
            'status' => 'PENDING_APPROVAL',
            'po_id' => $po->id,
            'po_number' => $po->po_number,
            'supplier_name' => $supplier->name,
            'total_cost' => $totalCost,
            'items' => $validatedItems,
            'note' => 'Draf PO tersimpan. Menunggu persetujuan manusia sebelum dieksekusi.',
        ];
    }

    protected function logStep(int $userId, string $runId, string $stepType, ?string $toolName, ?array $payload, string $summary): void
    {
        AgentActionLog::create([
            'user_id' => $userId,
            'run_id' => $runId,
            'step_type' => $stepType,
            'tool_name' => $toolName,
            'payload' => $payload,
            'summary' => $summary,
        ]);
    }

    /**
     * Membersihkan simbol Markdown mentah agar teks ringkasan & penalaran AI tampil rapi di UI.
     */
    protected function cleanPlainText(string $text): string
    {
        $text = preg_replace('/^#{1,6}\s*/m', '', $text);
        $text = preg_replace('/\*\*(.*?)\*\*/s', '$1', $text);
        $text = preg_replace('/__(.*?)__/s', '$1', $text);
        $text = preg_replace('/^\s*[-*_]{3,}\s*$/m', '', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }
}