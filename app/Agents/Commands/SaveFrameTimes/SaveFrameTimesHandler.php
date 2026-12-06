<?php

declare(strict_types=1);

namespace App\Agents\Commands\SaveFrameTimes;

use App\Agents\Dtos\FrameSettlement;
use App\Agents\Models\EngineFrameTime;
use App\Bus\Attributes\QueriesModelDirectly;
use App\Bus\Contracts\CommandHandler;
use App\States\Engine\Engine\EngineAccess;
use Illuminate\Support\Str;

/**
 * Checks the engine may address every settled frame's stack, then writes all their checkpoints in one statement,
 * without a stack lock.
 */
#[QueriesModelDirectly]
final readonly class SaveFrameTimesHandler implements CommandHandler
{
    public function __construct(private EngineAccess $access) {}

    public function handle(SaveFrameTimesCommand $command): void
    {
        if ($command->settlements === []) {
            return;
        }

        foreach ($command->settlements as $settlement) {
            $this->access->assertTargetOrCleanupGranted(
                $settlement->target,
                SaveFrameTimesCommand::CLEANUP_SCOPE,
            );
        }

        $this->recordMany($command->settlements);
    }

    /**
     * Writes every settlement in one statement, moving a frame's existing checkpoint to its new time. The time is bound
     * as its microsecond text, since an upsert skips the casts and a bound date keeps only whole seconds.
     *
     * @param  list<FrameSettlement>  $settlements
     */
    private function recordMany(array $settlements): void
    {
        $records = array_map(fn (FrameSettlement $settlement) => [
            'id' => (string) Str::ulid(),
            'frame_id' => $settlement->frameId,
            'stack_id' => $settlement->stackId,
            'settled_at' => $settlement->settledAt,
        ], $settlements);

        EngineFrameTime::query()->upsert($records, ['frame_id'], ['stack_id', 'settled_at']);
    }
}
