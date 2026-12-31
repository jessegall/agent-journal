<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An automation keeps every chat the turns of the agents that wrote it counted for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->json('work_subjects')->default('[]');
        });
    }

    public function down(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->dropColumn('work_subjects');
        });
    }
};
