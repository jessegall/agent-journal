<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When the copy of an agent is measured again and an empty folder is looked in again, so a round reads only what is due.
 */
return new #[RunsBesideOldVersion('Columns with a default and indexes that only the new version reads.')] class extends Migration
{
    /**
     * An index made while others write cannot stand inside a transaction.
     */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('project_checkouts', static function (Blueprint $table): void {
            $table->timestampTz('measure_due_at')->useCurrent();
        });

        Schema::table('unused_volumes', static function (Blueprint $table): void {
            $table->timestampTz('look_due_at')->useCurrent();
            $table->index(['fault', 'look_due_at'])->online();
        });

        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS project_checkouts_measure_due '
            ."ON project_checkouts (measure_due_at) WHERE status <> 'ended' AND mode = 'worktree' AND shared_from_id IS NULL");

        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS project_checkouts_live_worktree_actor '
            ."ON project_checkouts (actor_id) WHERE status <> 'ended' AND mode = 'worktree' AND shared_from_id IS NULL");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS project_checkouts_measure_due');
        DB::statement('DROP INDEX IF EXISTS project_checkouts_live_worktree_actor');

        Schema::table('unused_volumes', static function (Blueprint $table): void {
            $table->dropIndex(['fault', 'look_due_at']);
            $table->dropColumn('look_due_at');
        });

        Schema::table('project_checkouts', static function (Blueprint $table): void {
            $table->dropColumn('measure_due_at');
        });
    }
};
