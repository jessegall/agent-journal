<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Agents\Dtos\FrameSettlement;
use App\Agents\Models\StackMeasurementLog;
use App\Resolvers\Agents\StackMeasurementLogResolver;

/**
 * Writes the settle times of many frames in one statement, which no single record can do for the others.
 */
final readonly class FrameTimeWriter
{
    /**
     * Writes every settlement, one statement for each stack, moving a frame's existing checkpoint to its new time.
     *
     * @param  list<FrameSettlement>  $settlements
     */
    public function write(array $settlements): void
    {
        $allStackIds = array_map(static fn (FrameSettlement $settlement) => $settlement->stackId, $settlements);
        $uniqueStackIds = array_unique($allStackIds);
        $stackIds = array_values($uniqueStackIds);

        $logs = StackMeasurementLogResolver::ofStacks($stackIds)->many()->resolve();
        $unlogged = collect($stackIds)->diff($logs->pluck('stack_id'));

        foreach ($unlogged as $stackId) {
            $logs->push(StackMeasurementLog::create($stackId));
        }

        $settlementsByStack = collect($settlements)->groupBy('stackId');

        foreach ($logs as $log) {
            $stackSettlements = array_values($settlementsByStack->get($log->stack_id)->all());
            $log->createEngineFrameTime($stackSettlements);
        }
    }
}
