<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CreateAgentWait;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Segments\Dtos\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Domain\Core\Agents\Data\CreateAgentWaitData;
use Domain\Core\Agents\Events\AgentWaitCreated;
use Domain\Core\Agents\Exceptions\AgentRefused;

#[Handles(CreateAgentWaitCommand::class)]
final readonly class CreateAgentWaitHandler extends CommandHandler
{
    public function __construct(private ShellSegmentCache $segments) {}

    /**
     * Finds the agent's running command it named and raises the wait for it; refuses a command that does not run.
     *
     * @return iterable<AgentWaitCreated>
     */
    public function handle(CreateAgentWaitCommand $command, CreateAgentWaitData $data): iterable
    {
        $refusal = AgentRefused::commandNotRunning($data->command);
        $segment = $this->segments->awaitableSegmentOf(
            $command->authenticatedActorId,
            $data->command,
        )->getOrThrow($refusal);

        yield $this->waitFor($command->authenticatedActorId, $segment, $data);
    }

    /**
     * The event that the agent waits for the segment.
     */
    private function waitFor(
        string $authenticatedActorId,
        ShellSegmentTime $segment,
        CreateAgentWaitData $data,
    ): AgentWaitCreated {
        return new AgentWaitCreated($authenticatedActorId, $segment->id, $segment->text, $data->title);
    }
}
