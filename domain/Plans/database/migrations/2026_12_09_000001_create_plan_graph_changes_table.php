<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_graph_changes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->string('actor_type', 16);
            $table->string('actor_id', 64);
            $table->jsonb('suggestion')->nullable();
            $table->jsonb('undo')->nullable();
            $table->timestampTz('expires_at');

            $table->unique(['plan_id', 'actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_graph_changes');
    }
};
