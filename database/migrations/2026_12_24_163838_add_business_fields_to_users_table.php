<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {$table->string('business_name')->default('Kedai Kopi UMKM')->after('name');
            $table->decimal('available_cash_budget', 15, 2)->default(5000000)->after('business_name');$table->string('whatsapp_number', 25)->nullable()->after('available_cash_budget');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {$table->dropColumn(['business_name', 'available_cash_budget', 'whatsapp_number']);
        });
    }
};