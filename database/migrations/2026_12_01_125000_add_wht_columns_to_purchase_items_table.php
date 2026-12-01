<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_items')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_items', 'wht_percent')) {
                    $table->decimal('wht_percent', 8, 2)->default(0.10)->after('exclusive_gst_amount');
                }
                if (!Schema::hasColumn('purchase_items', 'wht_amount')) {
                    $table->decimal('wht_amount', 15, 2)->default(0.00)->after('wht_percent');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_items')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                if (Schema::hasColumn('purchase_items', 'wht_amount')) {
                    $table->dropColumn('wht_amount');
                }
                if (Schema::hasColumn('purchase_items', 'wht_percent')) {
                    $table->dropColumn('wht_percent');
                }
            });
        }
    }
};
