<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->timestampTz('container_up_at')->nullable();
            $table->timestampTz('driver_ready_at')->nullable();
            $table->timestampTz('provider_completed_at')->nullable();
            $table->timestampTz('reply_delivered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->dropColumn(['container_up_at', 'driver_ready_at', 'provider_completed_at', 'reply_delivered_at']);
        });
    }
};
