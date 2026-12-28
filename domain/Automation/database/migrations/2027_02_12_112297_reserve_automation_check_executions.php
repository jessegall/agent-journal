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
            $table->boolean('check_started')->default(false);
        });

        Schema::create('automation_check_executions', function (Blueprint $table): void {
            $table->string('fingerprint', 64)->primary();
            $table->ulid('attempt');
            $table->timestampTz('expires_at')->index();
            $table->boolean('started')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_check_executions');

        Schema::table('automations', function (Blueprint $table): void {
            $table->dropColumn('check_started');
        });
    }
};
