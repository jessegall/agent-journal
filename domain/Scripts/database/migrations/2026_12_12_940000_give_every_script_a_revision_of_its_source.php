<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives every script whose newest revision is not the source it runs a revision of that source.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $newest = DB::table('script_revisions')
            ->selectRaw('distinct on (script_id) script_id, number, source')
            ->orderBy('script_id')
            ->orderByDesc('number');

        DB::table('scripts')
            ->leftJoinSub($newest, 'newest', fn (JoinClause $join) => $join->on('newest.script_id', 'scripts.id'))
            ->whereRaw('newest.source is distinct from scripts.source')
            ->select(['scripts.id', 'scripts.actor_id', 'scripts.source', 'newest.number'])
            ->chunkById(100, function (Collection $scripts): void {
                DB::table('script_revisions')->insert($scripts->map($this->revisionOf(...))->all());
            }, 'scripts.id', 'id');
    }

    /**
     * The columns of the script's next revision.
     *
     * @param  stdClass  $script
     * @return array<string, mixed>
     */
    private function revisionOf(stdClass $script): array
    {
        return [
            'id' => (string) Str::ulid(),
            'script_id' => $script->id,
            'actor_id' => $script->actor_id,
            'number' => ($script->number ?? 0) + 1,
            'source' => $script->source,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
};
