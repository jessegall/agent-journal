<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenBindingMainRuntime;

use App\Agents\Commands\OpenAgentRuntime\OpenAgentRuntimeHandler;
use App\Agents\Drivers\Enums\DriverType;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Projects\PlacementGrant;
use App\Models\Projects\ProjectBinding;
use App\Projects\Values\PlacementTuple;
use App\Sessions\OpenedRuntime;

final readonly class OpenBindingMainRuntimeHandler implements CommandHandler
{
    public function __construct(
        private OpenAgentRuntimeHandler $runtimes,
    ) {}

    /**
     * The same opening as OpenAgentRuntime for a top-level runtime, without the seat at this journal's main desk: a
     * connected project's main agent belongs to its own project and environment, so its start never fences the main
     * agent seated here. Once its runtime is adopted, the agent's placement on the folder is granted, so every later
     * claim and renewal compares against it whole.
     */
    public function handle(OpenBindingMainRuntimeCommand $command): OpenedRuntime
    {
        $runtime = $command->asAgentRuntime(DriverType::ofOwnTerminal());
        $opened = $this->runtimes->handle($runtime->withDispatcher($command->dispatchedBy()));

        PlacementGrant::grantFor(PlacementTuple::current(
            ProjectBinding::findLockedById($command->bindingId),
            Agent::query()->findOrFail($command->agentId),
        ));

        return $opened;
    }
}
