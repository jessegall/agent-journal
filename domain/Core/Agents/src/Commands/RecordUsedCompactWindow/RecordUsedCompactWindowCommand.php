<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\RecordUsedCompactWindow;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Models\Agent;

/**
 * Records after how many tokens the driver of the agent compacts its context, as the driver reports it.
 *
 * @extends AgentCommand<null>
 */
#[ChangesOwnRows]
#[InternalCommand]
final readonly class RecordUsedCompactWindowCommand extends AgentCommand
{
    /**
     * @param  string  $agentId
     * @param  int  $window  0 when the driver chooses it itself
     * @param  bool  $isChosen  whether a user chose it in the driver, so the agent keeps it as its own
     */
    public function __construct(
        #[Target(Agent::class)]
        public string $agentId,
        public int $window,
        public bool $isChosen,
    ) {}
}
