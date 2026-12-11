<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('offline_client_id')->nullable();
            $table->uuid('offline_order_id')->nullable();
            $table->timestamp('sold_at')->nullable()->index();
            $table->boolean('inventory_review_required')->default(false);
            $table->json('inventory_review_details')->nullable();
            $table->foreignId('inventory_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inventory_reviewed_at')->nullable();
            $table->unique(['offline_client_id', 'offline_order_id'], 'orders_offline_ids_unique');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_offline_ids_unique');
            $table->dropConstrainedForeignId('inventory_reviewed_by');
            $table->dropIndex(['sold_at']);
            $table->dropColumn([
                'offline_client_id',
                'offline_order_id',
                'sold_at',
                'inventory_review_required',
                'inventory_review_details',
                'inventory_reviewed_at',
            ]);
        });
    }
};
