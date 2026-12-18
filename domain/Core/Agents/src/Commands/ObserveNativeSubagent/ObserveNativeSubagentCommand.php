<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ObserveNativeSubagent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Drivers\Data\NativeSubagentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Records what a run's driver reported about a native child of its agent, or, without a report, that the run ended
 * while children were still running in it.
 *
 * @extends AgentCommand<void>
 */
#[Atomic]
final readonly class ObserveNativeSubagentCommand extends AgentCommand implements InternalCommand
{
    /**
     * @param  string  $runId
     * @param  Option<NativeSubagentData>  $report
     */
    public function __construct(
        #[Target(DriverRun::class)]
        public string $runId,
        public Option $report = new None(),
    ) {}
}
