<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('void_requests', function (Blueprint $table) {
            $table->uuid('offline_request_id')->nullable()->unique();
            $table->foreignUuid('offline_client_id')->nullable()->constrained('pos_devices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('void_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('offline_client_id');
            $table->dropUnique(['offline_request_id']);
            $table->dropColumn('offline_request_id');
        });
    }
};
