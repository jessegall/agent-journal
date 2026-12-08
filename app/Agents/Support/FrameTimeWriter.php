<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Agents\Dtos\FrameSettlement;
use App\Agents\Models\AgentStackRecord;
use App\Agents\Models\StackMeasurementLog;
use App\Resolvers\Agents\AgentStackRecordResolver;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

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
        $logs = self::logsOf($settlements);

        $settlementsByStack = collect($settlements)->groupBy('stackId');

        foreach ($logs as $log) {
            $stackSettlements = array_values($settlementsByStack->get($log->stack_id)->all());
            $log->createEngineFrameTime($stackSettlements);
        }
    }

    /**
     * The measurement log of each stack these settlements belong to, made for a stack that has none yet.
     *
     * @param  list<FrameSettlement>  $settlements
     * @return Collection<int, StackMeasurementLog>
     */
    private static function logsOf(array $settlements): Collection
    {
        $allStackIds = array_map(static fn (FrameSettlement $settlement) => $settlement->stackId, $settlements);
        $uniqueStackIds = array_unique($allStackIds);
        $stackIds = array_values($uniqueStackIds);

        $resolved = AgentStackRecordResolver::collection($stackIds)->acrossEveryAgent()->resolve();
        $stacks = EloquentCollection::make($resolved->all());
        $stacks->load('measurementLog');

        return $stacks->map(self::logOf(...));
    }

    /**
     * The stack's measurement log, made when the engine measures it for the first time.
     */
    private static function logOf(AgentStackRecord $stack): StackMeasurementLog
    {
        if ($stack->measurementLog !== null) {
            return $stack->measurementLog;
        }

        return $stack->createStackMeasurementLog();
    }
}
