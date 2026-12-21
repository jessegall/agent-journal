<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds who has a task beside who made it. Every task stays with its maker; one whose maker is gone gets nobody and waits
 * for a user to give it away.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->string('holder_actor_id', 64)->nullable();
            $table->boolean('needs_holder')->default(false);

            $table->index(['holder_actor_id', 'status']);
        });

        $this->tasksOfThoseThere()->update(['holder_actor_id' => DB::raw('actor_id')]);

        DB::table('tasks')->whereNull('holder_actor_id')->update(['needs_holder' => true]);
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropIndex(['holder_actor_id', 'status']);
            $table->dropColumn(['holder_actor_id', 'needs_holder']);
        });
    }

    /**
     * The tasks made by a user or an agent that still exists.
     */
    private function tasksOfThoseThere(): Builder
    {
        return DB::table('tasks')->where(static fn (Builder $tasks): Builder => $tasks
            ->whereIn('actor_id', DB::table('users')->select('id'))
            ->orWhereIn('actor_id', DB::table('agents')->select('actor_id')));
    }
};
