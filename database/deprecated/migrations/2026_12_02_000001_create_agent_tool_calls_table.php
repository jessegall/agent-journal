<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_tool_calls', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('actor_type', 16);
            $table->string('actor_id');
            $table->string('tool', 128);
            $table->text('arguments');
            $table->text('answer');
            $table->string('outcome', 64);
            $table->unsignedInteger('milliseconds');
            $table->timestampsTz();

            $table->index(['actor_type', 'actor_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_tool_calls');
    }
};
