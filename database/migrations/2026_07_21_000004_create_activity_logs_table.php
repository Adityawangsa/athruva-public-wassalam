<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('activity_type', 50)->index();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->integer('points_change')->nullable();
            $table->decimal('amount_idr', 15, 2)->nullable();
            $table->string('status', 20)->default('completed');
            $table->timestamp('occurred_at')->useCurrent()->index();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('activity_logs'); }
};
