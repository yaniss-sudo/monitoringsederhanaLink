<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin')->after('email');     // 'admin' | 'cashier'
            $table->string('status')->default('active')->after('role');  // 'pending' | 'active' | 'rejected'
            $table->string('phone')->nullable()->after('status');
            $table->string('node_code')->nullable()->after('phone');
            $table->string('node_name')->nullable()->after('node_code');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'status', 'phone', 'node_code', 'node_name']);
        });
    }
};
