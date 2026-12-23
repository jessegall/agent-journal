<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Creates the periods of work the runs of an actor belong to, and gives the runs that are open now one each for the
     * record they work for. Of a run that ended before, nothing says in which period it was, so it stays without one.
     */
    public function up(): void
    {
        Schema::create('work_scopes', static function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('actor_id', 64);
            $table->string('subject', 128);
            $table->timestampTz('closed_at')->nullable();

            $table->timestampsTz();
        });

        DB::statement(<<<'SQL'
            create unique index work_scopes_one_open on work_scopes (actor_id, subject) where closed_at is null
            SQL);

        Schema::table('driver_runs', static function (Blueprint $table): void {
            $table->foreignUlid('work_scope_id')->nullable()->index()->constrained('work_scopes')->nullOnDelete();
        });

        $open = DB::table('driver_runs')->where('is_ended', false)->distinct()->get(['actor_id', 'subject']);

        foreach ($open as $work) {
            $this->bindOpenRuns($work->actor_id, $work->subject);
        }
    }

    /**
     * Puts the open runs of the actor on the subject in a new period.
     */
    private function bindOpenRuns(string $actorId, string $subject): void
    {
        $scopeId = strtolower((string) Str::ulid());

        DB::table('work_scopes')->insert([
            'id' => $scopeId,
            'actor_id' => $actorId,
            'subject' => $subject,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('driver_runs')
            ->where('is_ended', false)
            ->where(static fn (Builder $runs): Builder => $runs
                ->where('actor_id', $actorId)
                ->where('subject', $subject))
            ->update(['work_scope_id' => $scopeId]);
    }
};
