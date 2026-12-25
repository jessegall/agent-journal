<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CleanUpFreeSubagents;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Jobs\FreeSubagentRetirement;
use Generator;

#[Handles(CleanUpFreeSubagentsCommand::class)]
final readonly class CleanUpFreeSubagentsHandler extends CommandHandler
{
    /**
     * Yields the job that does it, as each subagent can cost a look in its copy of the project.
     *
     * @return Generator<int, BusMessage>
     */
    public function handle(): Generator
    {
        yield new FreeSubagentRetirement();
    }
}
