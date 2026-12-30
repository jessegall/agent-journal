<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the reason the owner gave for refusing a change; empty when none was given.
     */
    public function up(): void
    {
        Schema::table('integration_changes', function (Blueprint $table): void {
            $table->text('reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('integration_changes', function (Blueprint $table): void {
            $table->dropColumn('reason');
        });
    }
};
