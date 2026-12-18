<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Links each native child's run to the child's agent in place of its actor; the link empties when the agent is
     * deleted, and the row stays so a late report of that child is not taken for a new one.
     */
    public function up(): void
    {
        Schema::table('native_occurrences', function (Blueprint $table): void {
            $table->ulid('child_id')->nullable()->unique();
            $table->foreign('child_id')->references('id')->on('agents')->nullOnDelete();
            $table->index(['host_actor_id', 'occurrence']);
        });

        DB::statement(<<<'SQL'
            update native_occurrences
            set child_id = agents.id
            from agents
            where agents.actor_id = native_occurrences.child_actor_id and agents.native_key is not null
            SQL);

        Schema::table('native_occurrences', function (Blueprint $table): void {
            $table->dropUnique(['child_actor_id', 'occurrence']);
            $table->dropColumn('child_actor_id');
        });
    }
};
