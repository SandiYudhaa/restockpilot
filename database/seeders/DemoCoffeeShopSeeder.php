<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\SalesTransaction;
use App\Models\Supplier;
use App\Models\SupplierIngredient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoCoffeeShopSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'owner@kopisenja.id'],
            [
                'name' => 'Sandi Yudha',
                'business_name' => 'Kedai Kopi Senja UMKM',
                'available_cash_budget' => 2500000,
                'whatsapp_number' => '6281234567890',
                'password' => Hash::make('password123'),
            ]
        );

        // Bersihkan data lama milik akun demo agar tidak duplikat jika seeder dijalankan ulang
        $user->salesTransactions()->delete();
        $user->purchaseOrders()->delete();
        $user->agentActionLogs()->delete();
        $user->menus()->delete();
        $user->suppliers()->delete();
        $user->ingredients()->delete();

        // 1. Bahan Baku (disusun agar ada kondisi KRITIS cepat basi, KRITIS tahan lama, MENIPIS, dan AMAN)
        $susu = Ingredient::create([
            'user_id' => $user->id,
            'name' => 'Susu UHT Full Cream',
            'unit' => 'ml',
            'current_stock' => 3000,
            'min_threshold' => 4000,
            'shelf_life_days' => 7,
        ]);

        $kopi = Ingredient::create([
            'user_id' => $user->id,
            'name' => 'Biji Kopi House Blend',
            'unit' => 'gram',
            'current_stock' => 650,
            'min_threshold' => 1000,
            'shelf_life_days' => 60,
        ]);

        $aren = Ingredient::create([
            'user_id' => $user->id,
            'name' => 'Sirup Gula Aren',
            'unit' => 'ml',
            'current_stock' => 1400,
            'min_threshold' => 1000,
            'shelf_life_days' => 30,
        ]);

        $cup = Ingredient::create([
            'user_id' => $user->id,
            'name' => 'Cup Plastik 14oz',
            'unit' => 'pcs',
            'current_stock' => 180,
            'min_threshold' => 100,
            'shelf_life_days' => 365,
        ]);

        $matcha = Ingredient::create([
            'user_id' => $user->id,
            'name' => 'Bubuk Matcha Ceremonial',
            'unit' => 'gram',
            'current_stock' => 900,
            'min_threshold' => 200,
            'shelf_life_days' => 90,
        ]);

        // 2. Supplier dengan trade-off harga, MOQ, dan kecepatan kirim
        $grosir = Supplier::create([
            'user_id' => $user->id,
            'name' => 'Distributor Grosir Jaya',
            'whatsapp_number' => '6281111222333',
            'lead_time_days' => 3,
            'notes' => 'Harga paling murah, tetapi minimal order besar dan pengiriman 3 hari.',
        ]);

        $cepat = Supplier::create([
            'user_id' => $user->id,
            'name' => 'Agen Cepat Bahan Kopi',
            'whatsapp_number' => '6281222333444',
            'lead_time_days' => 1,
            'notes' => 'Pengiriman cepat 1 hari sampai dan MOQ fleksibel, cocok untuk stok kritis.',
        ]);

        $roastery = Supplier::create([
            'user_id' => $user->id,
            'name' => 'Roastery Nusantara',
            'whatsapp_number' => '6281333444555',
            'lead_time_days' => 2,
            'notes' => 'Spesialis biji kopi segar dan sirup gula aren, gratis ongkir area Jakarta.',
        ]);

        // 3. Katalog Harga Supplier
        $catalogs = [
            // Susu UHT (1 karton = 12000 ml)
            ['supplier_id' => $grosir->id, 'ingredient_id' => $susu->id, 'unit_price' => 195000, 'pack_size' => 12000, 'min_order_qty' => 3],
            ['supplier_id' => $cepat->id, 'ingredient_id' => $susu->id, 'unit_price' => 210000, 'pack_size' => 12000, 'min_order_qty' => 1],

            // Biji Kopi (1 pack = 1000 gram)
            ['supplier_id' => $cepat->id, 'ingredient_id' => $kopi->id, 'unit_price' => 185000, 'pack_size' => 1000, 'min_order_qty' => 1],
            ['supplier_id' => $roastery->id, 'ingredient_id' => $kopi->id, 'unit_price' => 165000, 'pack_size' => 1000, 'min_order_qty' => 2],

            // Sirup Gula Aren (1 jerigen = 2000 ml)
            ['supplier_id' => $grosir->id, 'ingredient_id' => $aren->id, 'unit_price' => 75000, 'pack_size' => 2000, 'min_order_qty' => 2],
            ['supplier_id' => $roastery->id, 'ingredient_id' => $aren->id, 'unit_price' => 78000, 'pack_size' => 2000, 'min_order_qty' => 1],

            // Cup Plastik 14oz (1 slop = 50 pcs)
            ['supplier_id' => $grosir->id, 'ingredient_id' => $cup->id, 'unit_price' => 22000, 'pack_size' => 50, 'min_order_qty' => 4],
            ['supplier_id' => $cepat->id, 'ingredient_id' => $cup->id, 'unit_price' => 25000, 'pack_size' => 50, 'min_order_qty' => 2],

            // Bubuk Matcha (1 pack = 500 gram)
            ['supplier_id' => $cepat->id, 'ingredient_id' => $matcha->id, 'unit_price' => 140000, 'pack_size' => 500, 'min_order_qty' => 1],
        ];

        foreach ($catalogs as $row) {
            SupplierIngredient::create($row);
        }

        // 4. Menu & Resep (Bill of Materials)
        $kopsu = Menu::create(['user_id' => $user->id, 'name' => 'Es Kopi Susu Gula Aren', 'selling_price' => 22000]);
        $americano = Menu::create(['user_id' => $user->id, 'name' => 'Iced Americano', 'selling_price' => 18000]);
        $matchaLatte = Menu::create(['user_id' => $user->id, 'name' => 'Iced Matcha Latte', 'selling_price' => 25000]);

        $recipes = [
            [$kopsu->id, $kopi->id, 18],
            [$kopsu->id, $susu->id, 120],
            [$kopsu->id, $aren->id, 25],
            [$kopsu->id, $cup->id, 1],

            [$americano->id, $kopi->id, 18],
            [$americano->id, $cup->id, 1],

            [$matchaLatte->id, $matcha->id, 12],
            [$matchaLatte->id, $susu->id, 150],
            [$matchaLatte->id, $cup->id, 1],
        ];

        foreach ($recipes as [$menuId, $ingId, $qty]) {
            MenuRecipe::create([
                'menu_id' => $menuId,
                'ingredient_id' => $ingId,
                'quantity_needed' => $qty,
            ]);
        }

        // 5. Riwayat Penjualan 7 Hari Terakhir (untuk perhitungan burn rate nyata)
        $dailyVolumes = [
            [28, 12, 9],
            [32, 10, 11],
            [26, 14, 8],
            [35, 13, 10],
            [30, 11, 12],
            [31, 12, 10],
            [29, 13, 10],
        ];

        foreach ($dailyVolumes as $dayOffset => [$qKopsu, $qAmer, $qMatcha]) {
            $date = Carbon::now()->subDays(6 - $dayOffset);

            SalesTransaction::create([
                'user_id' => $user->id,
                'menu_id' => $kopsu->id,
                'quantity_sold' => $qKopsu,
                'total_revenue' => $qKopsu * 22000,
                'sold_at' => $date,
            ]);

            SalesTransaction::create([
                'user_id' => $user->id,
                'menu_id' => $americano->id,
                'quantity_sold' => $qAmer,
                'total_revenue' => $qAmer * 18000,
                'sold_at' => $date,
            ]);

            SalesTransaction::create([
                'user_id' => $user->id,
                'menu_id' => $matchaLatte->id,
                'quantity_sold' => $qMatcha,
                'total_revenue' => $qMatcha * 25000,
                'sold_at' => $date,
            ]);
        }
    }
}