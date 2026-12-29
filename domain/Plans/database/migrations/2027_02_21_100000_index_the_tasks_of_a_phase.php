<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_phase_tasks', function (Blueprint $table): void {
            $table->index(['phase_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::table('plan_phase_tasks', function (Blueprint $table): void {
            $table->dropIndex(['phase_id', 'position']);
        });
    }
};
