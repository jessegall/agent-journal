<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', function (Blueprint $table): void {
            $table->timestampTz('check_at')->nullable()->index();
            $table->ulid('check_attempt')->nullable();
            $table->jsonb('check_state')->nullable();
        });

        Schema::table('automation_runs', function (Blueprint $table): void {
            $table->text('check_output')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('automation_runs', function (Blueprint $table): void {
            $table->dropColumn('check_output');
        });

        Schema::table('automations', function (Blueprint $table): void {
            $table->dropIndex(['check_at']);
            $table->dropColumn(['check_at', 'check_attempt', 'check_state']);
        });
    }
};
