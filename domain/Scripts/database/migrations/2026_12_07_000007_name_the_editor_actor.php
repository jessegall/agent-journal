<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const string PREVIOUS_AGENT_COLUMN = 'agent_id';

    public function up(): void
    {
        if (! Schema::hasColumn('script_editor_bindings', self::PREVIOUS_AGENT_COLUMN)) {
            return;
        }

        Schema::table('script_editor_bindings', function (Blueprint $table): void {
            $table->dropForeign([self::PREVIOUS_AGENT_COLUMN]);
            $table->dropUnique([self::PREVIOUS_AGENT_COLUMN]);
            $table->renameColumn(self::PREVIOUS_AGENT_COLUMN, 'actor_id');
            $table->string('actor_type', 16)->default('agent');
            $table->unique(['actor_type', 'actor_id']);
        });
    }

    public function down(): void
    {
        Schema::table('script_editor_bindings', function (Blueprint $table): void {
            $table->dropUnique(['actor_type', 'actor_id']);
            $table->dropColumn('actor_type');
            $table->renameColumn('actor_id', self::PREVIOUS_AGENT_COLUMN);
            $table->unique(self::PREVIOUS_AGENT_COLUMN);
            $table->foreign(self::PREVIOUS_AGENT_COLUMN)->references('id')->on('agents');
        });
    }
};
