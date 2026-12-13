<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom identitas KYC kasir pada tabel users
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->after('name');
            $table->text('address')->nullable()->after('phone');
            $table->string('ktp_path')->nullable()->after('address');
            $table->string('selfie_path')->nullable()->after('ktp_path');
        });

        // 2. Tabel stok kuota voucher yang dimiliki tiap kasir per paket
        Schema::create('cashier_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->unsignedInteger('remaining_qty')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'package_id']);
        });

        // 3. Tabel pengajuan/request kuota voucher dari Kasir ke Admin Pengelola wids-shop
        Schema::create('voucher_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique(); // Kode Nota Grosir (mis. REQ-XXXXXXXX)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $table->string('package_name');
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('requested_qty');
            $table->unsignedInteger('approved_qty')->nullable(); // Bisa disesuaikan Admin sesuai nominal bayar
            $table->unsignedBigInteger('total_paid')->default(0); // Nominal yang dibayar kasir
            $table->string('proof_path')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->text('admin_note')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_requests');
        Schema::dropIfExists('cashier_stocks');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nik', 'address', 'ktp_path', 'selfie_path']);
        });
    }
};
