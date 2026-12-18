<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartAgentWait;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use Domain\Core\Agents\Data\StartAgentWaitData;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Generator;

#[Handles(StartAgentWaitCommand::class)]
final readonly class StartAgentWaitHandler extends CommandHandler
{
    public function __construct(private ShellSegmentReader $segments) {}

    /**
     * Finds the agent's running command it named and raises the wait for it; refuses a command that does not run.
     *
     * @param  StartAgentWaitCommand  $command
     * @param  StartAgentWaitData  $data
     * @return Generator<mixed, AgentWaitStarted>
     */
    public function handle(StartAgentWaitCommand $command, StartAgentWaitData $data): Generator
    {
        $refusal = AgentRefused::commandNotRunning($data->command);
        $awaitable = $this->segments->awaitableSegmentOf($command->authenticatedActorId, $data->command);
        $segment = $awaitable->getOrThrow($refusal);

        yield new AgentWaitStarted(
            $command->authenticatedActorId,
            $segment->id,
            $segment->text,
            $data->title,
            $command->inboxId,
        );
    }
}
