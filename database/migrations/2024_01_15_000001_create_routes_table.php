<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->string('origin', 3); // IST, AYT и т.д.
            $table->string('destination', 3);
            $table->string('name'); // "Стамбул ↔ Москва"
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['origin', 'destination']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routes');
    }
};
