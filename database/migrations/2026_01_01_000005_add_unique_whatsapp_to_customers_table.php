<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enforce unique canonical WhatsApp numbers at the database schema level.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_whatsapp_idx');
            $table->unique('whatsapp', 'customers_whatsapp_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique('customers_whatsapp_unique');
            $table->index('whatsapp', 'customers_whatsapp_idx');
        });
    }
};
