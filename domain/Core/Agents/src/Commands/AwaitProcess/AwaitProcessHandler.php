<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AwaitProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Generator;

#[Handles(AwaitProcessCommand::class)]
final readonly class AwaitProcessHandler extends CommandHandler
{
    public function __construct(private ProcessReader $processes) {}

    /**
     * Finds the agent's background process that still runs and raises the wait for it; refuses another process.
     *
     * @param  AwaitProcessCommand  $command
     * @return Generator<mixed, AgentWaitStarted>
     */
    public function handle(AwaitProcessCommand $command): Generator
    {
        $refusal = AgentRefused::processNotRunning($command->processId);
        $process = $this->runningProcessOf($command)->getOrThrow($refusal);

        yield new AgentWaitStarted(
            $command->authenticatedActorId,
            $process->id,
            $process->name->getOrElse($process->command),
            $command->inboxId,
        );
    }

    /**
     * The process the command names among the agent's background processes that run or wait to run.
     *
     * @param  AwaitProcessCommand  $command
     * @return Option<ProcessResource>
     */
    private function runningProcessOf(AwaitProcessCommand $command): Option
    {
        $running = $this->processes->runningInBackgroundOf($command->authenticatedActorId);
        $process = array_find($running, static fn (ProcessResource $found): bool => $found->id === $command->processId);

        return Option::fromValue($process);
    }
}
