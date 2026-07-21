<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('type', 30)->nullable()->after('transaction_id')->comment('renewal, upgrade, new_registration');
            $table->text('qris_image_url')->nullable()->after('payment_method');
            $table->timestamp('expires_at')->nullable()->after('qris_image_url');
            
            // Ensure transaction_id acts as an indexed unique identifier for Midtrans order_id
            // (Already unique from V1)
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['type', 'qris_image_url', 'expires_at']);
        });
    }
};
