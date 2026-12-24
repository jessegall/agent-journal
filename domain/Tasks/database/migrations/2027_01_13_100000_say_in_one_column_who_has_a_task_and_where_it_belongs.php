<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Whether somebody has a task, and whether it belongs to a project, each have three answers and now one column. The
 * database keeps the answer and the id beside it the same.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->string('holding')->default('anyone');
            $table->string('place')->default('outside');
        });

        DB::statement(<<<'SQL'
            update tasks set
                holding = case when holder_actor_id is not null then 'held' when needs_holder then 'lost' else 'anyone' end,
                place = case when project_id is not null then 'project' when is_project_known then 'outside' else 'unknown' end
            SQL);

        DB::statement(<<<'SQL'
            alter table tasks
                add constraint tasks_held_has_holder check ((holding = 'held') = (holder_actor_id is not null)),
                add constraint tasks_place_has_project check ((place = 'project') = (project_id is not null))
            SQL);

        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropColumn(['needs_holder', 'is_project_known']);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->boolean('needs_holder')->default(false);
            $table->boolean('is_project_known')->default(true);
        });

        DB::statement("update tasks set needs_holder = (holding = 'lost'), is_project_known = (place <> 'unknown')");
        DB::statement('alter table tasks drop constraint tasks_held_has_holder, drop constraint tasks_place_has_project');

        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropColumn(['holding', 'place']);
        });
    }
};
