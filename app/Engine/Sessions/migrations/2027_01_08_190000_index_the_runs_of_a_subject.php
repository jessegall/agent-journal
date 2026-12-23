<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the runs about one subject, such as a chat, without reading the whole table.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->index(['subject', 'created_at', 'id']);
        });
    }

    /**
     * Takes the index away.
     */
    public function down(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->dropIndex(['subject', 'created_at', 'id']);
        });
    }
};
