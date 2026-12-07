<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();             // kode pesanan acak (juga referensi ke WIDS)
            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            // Salinan data paket saat dipesan, supaya riwayat tidak berubah bila paket diedit/dihapus
            $table->string('package_name', 60);
            $table->unsignedInteger('duration_minutes');
            $table->unsignedInteger('price');
            $table->string('customer_name', 80);
            $table->string('customer_phone', 20);
            $table->string('status', 12)->default('pending')->index(); // pending | paid | rejected
            $table->string('voucher_code', 16)->nullable();
            $table->string('voucher_error', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
