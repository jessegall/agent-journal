<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_switches', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('session_id')->unique()->constrained('agent_sessions')->cascadeOnDelete();
            $table->foreignUlid('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->string('driver');
            $table->string('model');
            $table->string('effort');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_switches');
    }
};
