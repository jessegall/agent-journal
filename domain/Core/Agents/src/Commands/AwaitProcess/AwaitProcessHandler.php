<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AwaitProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Shell\Commands\ShowProcessEnd\ShowProcessEndCommand;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\Enums\AwaitOutcome;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(AwaitProcessCommand::class)]
final readonly class AwaitProcessHandler extends CommandHandler
{
    /**
     * Raises the wait for the agent's background process that runs or waits to run; one that ended is not waited for,
     * as the answer says so, and another process is refused. A native agent cannot wait for one that runs, as nothing starts it again.
     *
     * @param  AwaitProcessCommand  $command
     * @return Generator<mixed, AgentWaitStarted|ShowProcessEndCommand, mixed, AwaitOutcome>
     */
    public function handle(AwaitProcessCommand $command): Generator
    {
        $process = $this->processOf($command)->getOrThrow(AgentRefused::processNotRunning($command->processId));

        if (! $process->status->isPending()) {
            yield new ShowProcessEndCommand($command->authenticatedActorId, $process->id);

            return AwaitOutcome::Ended;
        }

        if (Agent::query()->forActorId($command->authenticatedActorId)->native()->exists()) {
            throw AgentRefused::waitOfNativeAgent();
        }

        yield new AgentWaitStarted(
            $command->authenticatedActorId,
            $process->id,
            $process->name->getOrElse($process->command),
            $command->inboxId,
        );

        return AwaitOutcome::Waiting;
    }

    /**
     * The process the command names among those the agent started in the background.
     *
     * @param  AwaitProcessCommand  $command
     * @return Option<Process>
     */
    private function processOf(AwaitProcessCommand $command): Option
    {
        return Process::query()->forActor($command->authenticatedActorId)->withReference($command->processId)
            ->option()
            ->filter(static fn (Process $process): bool => $process->isInBackground());
    }
}
