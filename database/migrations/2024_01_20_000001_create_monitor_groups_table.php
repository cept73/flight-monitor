<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // "Россия-Турция", "Россия-ОАЭ"
            $table->string('country_from'); // RU
            $table->string('country_to'); // TR
            $table->string('telegram_channel_id');
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable(); // {"days_window": 3, "min_discount_percent": 20}
            $table->timestamps();
            
            $table->index(['country_from', 'country_to']);
        });

        Schema::table('routes', function (Blueprint $table) {
            $table->foreignId('monitor_group_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            $table->dropForeign(['monitor_group_id']);
            $table->dropColumn('monitor_group_id');
        });
        
        Schema::dropIfExists('monitor_groups');
    }
};
