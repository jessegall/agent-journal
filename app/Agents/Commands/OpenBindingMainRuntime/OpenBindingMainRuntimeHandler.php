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
     * Opens a connected project's main runtime as OpenAgentRuntime does, without this journal's main seat, so it never
     * replaces the main agent here; once the runtime is adopted, its placement on the folder is granted for every later
     * claim and renewal.
     */
    public function handle(OpenBindingMainRuntimeCommand $command): OpenedRuntime
    {
        $runtime = $command->asAgentRuntime(DriverType::ofOwnTerminal());
        $opened = $this->runtimes->handle($runtime->withDispatcher($command->dispatchedBy()));

        $binding = ProjectBinding::findLockedById($command->bindingId);
        $agent = Agent::query()->findOrFail($command->agentId);
        PlacementGrant::create(PlacementTuple::current($binding, $agent));

        return $opened;
    }
}
