<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ends what agents that were deleted before still held of the folders of others. A copy of their own stays, as it
     * may hold work.
     */
    public function up(): void
    {
        DB::table('project_checkouts')
            ->where('status', '!=', 'ended')
            ->where(static fn (Builder $held): Builder => $held
                ->where('mode', 'project-folder')
                ->orWhereNotNull('shared_from_id'))
            ->whereNotIn('actor_id', DB::table('agents')->select('actor_id'))
            ->whereNotIn('actor_id', DB::table('users')->select('id'))
            ->update(['status' => 'ended']);
    }
};
