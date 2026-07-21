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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            
            // Riwayat transaksi terhapus jika member dihapus
            $table->foreignId('member_id')
                  ->constrained('members')
                  ->cascadeOnDelete();
                  
            // Menyimpan referensi paket jika transaksi merupakan upgrade/beli paket
            // Di-set NULL jika master paket suatu saat dihapus agar invoice tetap valid
            $table->foreignId('package_id')
                  ->nullable()
                  ->constrained('membership_packages')
                  ->nullOnDelete();
                  
            $table->string('transaction_id', 50)->unique();
            $table->string('product_name', 255);
            $table->string('product_category', 100)->nullable();
            
            $table->decimal('nominal', 15, 2);
            $table->string('currency', 10)->default('IDR');
            
            // Status transaksi (pending/success/failed) di-handle menggunakan Enum
            $table->string('status', 20)->default('pending');
            $table->string('payment_method', 50)->nullable();
            $table->string('invoice_number', 100)->nullable();
            $table->text('notes')->nullable();
            
            // Waktu terjadinya transaksi khusus (bisa berbeda dari created_at server)
            $table->timestamp('date')->useCurrent();
            
            $table->timestamps();
            
            // Composite Index untuk optimasi filter riwayat transaksi API
            // (Mempercepat query yang mencari transaksi member tertentu, dengan status tertentu, dan di-sort berdasarkan waktu)
            $table->index(['member_id', 'status', 'date'], 'idx_transactions_member_status_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
