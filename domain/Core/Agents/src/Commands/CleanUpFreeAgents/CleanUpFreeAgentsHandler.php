<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CleanUpFreeAgents;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Jobs\FreeAgentRetirement;
use Generator;

#[Handles(CleanUpFreeAgentsCommand::class)]
final readonly class CleanUpFreeAgentsHandler extends CommandHandler
{
    /**
     * Yields the job that does it, as each child agent can cost a look in its copy of the project.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(): Generator
    {
        yield new FreeAgentRetirement();
    }
}
