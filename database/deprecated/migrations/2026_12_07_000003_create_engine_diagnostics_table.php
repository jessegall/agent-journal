<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engine_diagnostics', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('stack_id')->unique()->constrained('agent_stacks')->cascadeOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engine_diagnostics');
    }
};
