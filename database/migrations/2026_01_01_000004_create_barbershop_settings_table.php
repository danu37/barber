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
        Schema::create('barbershop_settings', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->string('shop_name', 150);
            $table->text('address');
            $table->string('phone', 25);
            $table->time('opening_time');
            $table->time('closing_time');
            $table->uuid('qr_token')->unique();
            $table->boolean('is_open')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barbershop_settings');
    }
};
