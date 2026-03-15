<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->onDelete('cascade');
            $table->foreignId('monitor_group_id')->constrained()->onDelete('cascade');
            $table->string('telegram_channel_id');
            $table->decimal('price', 10, 2);
            $table->string('currency', 3)->default('RUB');
            $table->string('airline');
            $table->string('source');
            $table->json('calendar_data')->nullable();
            $table->json('reasons');
            $table->string('status')->default('pending');
            $table->dateTime('departure_date')->nullable();
            $table->dateTime('return_date')->nullable();
            $table->timestamps();

            $table->index(['status', 'telegram_channel_id']);
            $table->index(['monitor_group_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
