<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the files changed since a time, such as the start of a check, without reading the whole table.
     */
    public function up(): void
    {
        Schema::table('driver_run_file_changes', function (Blueprint $table): void {
            $table->index('created_at');
        });
    }

    /**
     * Takes the index away.
     */
    public function down(): void
    {
        Schema::table('driver_run_file_changes', function (Blueprint $table): void {
            $table->dropIndex(['created_at']);
        });
    }
};
