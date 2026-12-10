<?php

declare(strict_types=1);

namespace App\Agents\Commands\SaveFrameTimes;

use App\Agents\Dtos\FrameSettlement;
use App\Agents\Models\AgentStackRecord;
use App\Agents\Models\StackMeasurementLog;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\Engine\Engine\EngineAccess;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Checks the engine may address every settled frame's stack, then writes the checkpoints of each stack in one
 * statement, moving a frame's existing checkpoint to its new time, without a stack lock.
 *
 * @deprecated
 */
final readonly class SaveFrameTimesHandler implements CommandHandler
{
    public function __construct(private EngineAccess $access) {}

    public function handle(SaveFrameTimesCommand $command): void
    {
        $settlements = $command->settlements;

        if (! $this->hasSettlements($settlements)) {
            return;
        }

        foreach ($settlements as $settlement) {
            $this->access->assertTargetOrCleanupGranted(
                $settlement->target,
                SaveFrameTimesCommand::CLEANUP_SCOPE,
            );
        }

        $settlementsByStack = collect($settlements)->groupBy('stackId');

        foreach ($this->logsOf($settlements) as $log) {
            $stackSettlements = array_values($settlementsByStack->get($log->stack_id)->all());

            $log->createEngineFrameTime($stackSettlements);
        }
    }

    /** @phpstan-assert-if-true !array{} $settlements */
    private function hasSettlements(mixed $settlements): bool
    {
        return $settlements !== [];
    }

    /**
     * The measurement log of each stack these settlements belong to, made for a stack that has none yet.
     *
     * @param  list<FrameSettlement>  $settlements
     * @return Collection<int, StackMeasurementLog>
     */
    private function logsOf(array $settlements): Collection
    {
        $allStackIds = array_map(static fn (FrameSettlement $settlement) => $settlement->stackId, $settlements);
        $stackIds = array_values(array_unique($allStackIds));

        $resolved = AgentStackRecordResolver::collection($stackIds)->acrossEveryAgent()->resolve();
        $stacks = EloquentCollection::make($resolved->all());
        $stacks->load('measurementLog');

        return $stacks->map($this->logOf(...));
    }

    /**
     * The stack's measurement log, made when the engine measures it for the first time.
     */
    private function logOf(AgentStackRecord $stack): StackMeasurementLog
    {
        if ($stack->measurementLog !== null) {
            return $stack->measurementLog;
        }

        return $stack->createStackMeasurementLog();
    }
}
