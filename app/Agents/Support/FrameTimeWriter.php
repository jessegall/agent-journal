<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Agents\Dtos\FrameSettlement;
use App\Agents\Models\EngineFrameTime;
use App\Agents\Models\StackMeasurementLog;
use App\Resolvers\Agents\StackMeasurementLogResolver;
use Illuminate\Support\Str;

/**
 * Writes the settle times of many frames in one statement, which no single record can do for the others.
 */
final readonly class FrameTimeWriter
{
    /**
     * Writes every settlement, moving a frame's existing checkpoint to its new time. The time is bound as its
     * microsecond text, since an upsert skips the casts and a bound date keeps only whole seconds.
     *
     * @param  list<FrameSettlement>  $settlements
     */
    public function write(array $settlements): void
    {
        $allStackIds = array_map(static fn (FrameSettlement $settlement) => $settlement->stackId, $settlements);
        $stackIds = array_unique($allStackIds);

        $logs = StackMeasurementLogResolver::ofStacks(array_values($stackIds))->many()->resolve();
        $unlogged = collect($stackIds)->diff($logs->pluck('stack_id'));

        foreach ($unlogged as $stackId) {
            StackMeasurementLog::create($stackId);
        }

        $records = array_map(self::recordOf(...), $settlements);

        EngineFrameTime::query()->upsert($records, ['frame_id'], ['stack_id', 'settled_at']);
    }

    /**
     * @return array{id: string, frame_id: string, stack_id: string, settled_at: string}
     */
    private static function recordOf(FrameSettlement $settlement): array
    {
        return [
            'id' => (string) Str::ulid(),
            'frame_id' => $settlement->frameId,
            'stack_id' => $settlement->stackId,
            'settled_at' => $settlement->settledAt,
        ];
    }
}
