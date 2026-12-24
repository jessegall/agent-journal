<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds who approved a version of a script. A version a user wrote needs no approval of another; one of an agent
     * reaches nobody else until a user approves it.
     */
    public function up(): void
    {
        Schema::table('script_revisions', static function (Blueprint $table): void {
            $table->ulid('approved_by_actor_id')->nullable();
        });

        DB::table('script_revisions')
            ->whereIn('actor_id', static fn (Builder $users) => $users->select('id')->from('users'))
            ->update(['approved_by_actor_id' => DB::raw('actor_id')]);
    }
};
