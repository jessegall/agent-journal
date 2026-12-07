<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('script_editor_bindings', function (Blueprint $table): void {
            $table->dropForeign(['agent_id']);
            $table->dropUnique(['agent_id']);
            $table->renameColumn('agent_id', 'actor_id');
            $table->string('actor_type', 16)->default('agent');
            $table->unique(['actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::table('script_editor_bindings', function (Blueprint $table): void {
            $table->dropUnique(['actor_type', 'actor_id']);
            $table->dropColumn('actor_type');
            $table->renameColumn('actor_id', 'agent_id');
            $table->unique('agent_id');
            $table->foreign('agent_id')->references('id')->on('agents');
        });
    }
};
