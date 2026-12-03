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
            $table->timestampTz('launch_claimed_at')->nullable();
            $table->timestampTz('last_watched_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->dropColumn(['launch_claimed_at', 'last_watched_at']);
        });
    }
};
