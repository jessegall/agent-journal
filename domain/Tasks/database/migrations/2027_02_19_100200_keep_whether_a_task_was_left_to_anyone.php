<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps whether a task was left to anyone, and the maker of each held task as who gave it.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->boolean('left_to_anyone')->default(false);
        });

        DB::table('tasks')->where('holding', 'anyone')->update(['left_to_anyone' => true]);

        DB::table('tasks')
            ->where('holding', 'held')
            ->whereNull('giver_actor_id')
            ->update(['giver_actor_id' => DB::raw('actor_id')]);
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('tasks', static function (Blueprint $table): void {
            $table->dropColumn('left_to_anyone');
        });
    }
};
