<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the newest run of an agent without reading the whole table.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->index(['actor_id', 'created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->dropIndex(['actor_id', 'created_at', 'id']);
        });
    }
};
