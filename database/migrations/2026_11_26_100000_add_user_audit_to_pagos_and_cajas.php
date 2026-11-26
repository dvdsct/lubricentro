<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('registrado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('cajas', function (Blueprint $table) {
            $table->foreignId('abierta_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cerrada_por_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cerrada_por_user_id');
            $table->dropConstrainedForeignId('abierta_por_user_id');
        });

        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registrado_por_user_id');
        });
    }
};
