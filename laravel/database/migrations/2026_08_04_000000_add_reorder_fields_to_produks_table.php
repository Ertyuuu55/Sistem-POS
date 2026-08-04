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
        Schema::table('produks', function (Blueprint $table) {
            $table->integer('lead_time_hari')->default(3)->after('stok');
            $table->integer('stok_minimal')->default(10)->after('lead_time_hari');
            $table->string('supplier_nama')->nullable()->after('stok_minimal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->dropColumn(['lead_time_hari', 'stok_minimal', 'supplier_nama']);
        });
    }
};
