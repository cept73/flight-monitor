<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->onDelete('cascade');
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('RUB');
            $table->string('airline')->nullable();
            $table->dateTime('departure_date')->nullable();
            $table->boolean('is_deal')->default(false);
            $table->timestamps();
            
            $table->index(['route_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prices');
    }
};
