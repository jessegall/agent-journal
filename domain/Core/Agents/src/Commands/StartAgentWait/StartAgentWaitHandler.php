<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StartAgentWait;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Segments\Dtos\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Domain\Core\Agents\Data\StartAgentWaitData;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Exceptions\AgentRefused;

#[Handles(StartAgentWaitCommand::class)]
final readonly class StartAgentWaitHandler extends CommandHandler
{
    public function __construct(private ShellSegmentCache $segments) {}

    /**
     * Finds the agent's running command it named and raises the wait for it; refuses a command that does not run.
     *
     * @return iterable<AgentWaitStarted>
     */
    public function handle(StartAgentWaitCommand $command, StartAgentWaitData $data): iterable
    {
        $refusal = AgentRefused::commandNotRunning($data->command);
        $awaitable = $this->segments->awaitableSegmentOf($command->authenticatedActorId, $data->command);
        $segment = $awaitable->getOrThrow($refusal);

        yield $this->waitFor($command->authenticatedActorId, $segment, $data);
    }

    /**
     * The event that the agent waits for the segment.
     */
    private function waitFor(
        string $authenticatedActorId,
        ShellSegmentTime $segment,
        StartAgentWaitData $data,
    ): AgentWaitStarted {
        return new AgentWaitStarted($authenticatedActorId, $segment->id, $segment->text, $data->title);
    }
}
