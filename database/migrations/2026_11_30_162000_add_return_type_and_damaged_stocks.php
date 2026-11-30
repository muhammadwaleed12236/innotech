<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sale_returns', 'return_type')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                $table->string('return_type', 30)->default('fresh')->after('return_date');
            });
        }

        if (! Schema::hasColumn('sale_return_items', 'return_type')) {
            Schema::table('sale_return_items', function (Blueprint $table) {
                $table->string('return_type', 30)->default('fresh')->after('product_name');
            });
        }

        if (! Schema::hasTable('damaged_return_stocks')) {
            Schema::create('damaged_return_stocks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->unsignedBigInteger('sale_return_id')->nullable()->index();
                $table->unsignedBigInteger('sale_return_item_id')->nullable()->index();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('warehouse_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->string('return_type', 30)->default('damage')->index(); // damage, expired, near_expiry, defective
                $table->decimal('qty', 15, 2)->default(0);
                $table->decimal('unit_price', 15, 2)->default(0);
                $table->decimal('total_value', 15, 2)->default(0);
                $table->string('batch_no')->nullable();
                $table->date('expiry_date')->nullable();
                $table->string('status', 30)->default('pending')->index(); // pending, claimed_to_vendor, disposed, restored_to_fresh
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('damaged_return_stocks');
        if (Schema::hasColumn('sale_return_items', 'return_type')) {
            Schema::table('sale_return_items', function (Blueprint $table) {
                $table->dropColumn('return_type');
            });
        }
        if (Schema::hasColumn('sale_returns', 'return_type')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                $table->dropColumn('return_type');
            });
        }
    }
};
