<?php

declare(strict_types=1);

namespace Domain\Terminals\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Terminals\Data\MachineMoveData;
use Domain\Terminals\Data\MachinePreparationData;
use Domain\Terminals\Enums\MachineAgentState;
use Illuminate\Support\Carbon;

/**
 * The run's state with neither its login nor its run token.
 */
#[Generated('resource-shapes')]
final class MachineAgentResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $machineId
     * @param  string  $terminalChatId
     * @param  string  $projectId
     * @param  string  $runId
     * @param  string  $sourceRunId
     * @param  Option<string>  $outboundBundleId
     * @param  Option<string>  $returnBundleId
     * @param  Option<string>  $startCommit
     * @param  MachineAgentState  $state
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $endedAt
     * @param  Option<string>  $waitReportedAt
     * @param  Option<MachinePreparationData>  $preparation
     * @param  Option<MachineMoveData>  $move
     */
    public function __construct(
        public readonly string $id,
        public readonly string $machineId,
        public readonly string $terminalChatId,
        public readonly string $projectId,
        public readonly string $runId,
        public readonly string $sourceRunId,
        public readonly Option $outboundBundleId,
        public readonly Option $returnBundleId,
        public readonly Option $startCommit,
        public readonly MachineAgentState $state,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $endedAt,
        public readonly Option $waitReportedAt,
        public readonly Option $preparation,
        public readonly Option $move,
    ) {}
}
