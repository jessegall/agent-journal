<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('script_editor_bindings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('profile_key');
            $table->foreignUlid('owner_id')->constrained('users');
            $table->string('actor_type', 16)->default('agent');
            $table->ulid('actor_id');
            $table->unique(['actor_type', 'actor_id']);
            $table->foreignUlid('inbox_id')->unique()->constrained('inboxes');
            $table->unsignedBigInteger('generation');
            $table->timestampTz('due_at');
            $table->timestampTz('stopped_at')->nullable();
            $table->timestampTz('removed_at')->nullable();
            $table->unsignedBigInteger('save_version')->nullable();
            $table->ulid('save_message_id')->nullable();
            $table->timestampsTz();
            $table->index(['owner_id', 'profile_key', 'removed_at']);
            $table->index(['stopped_at', 'removed_at', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('script_editor_bindings');
    }
};
