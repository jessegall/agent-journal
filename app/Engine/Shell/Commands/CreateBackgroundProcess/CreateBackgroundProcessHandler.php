<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateBackgroundProcess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Shell\Commands\StartProcess\StartProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;
use Generator;

#[Handles(CreateBackgroundProcessCommand::class)]
final readonly class CreateBackgroundProcessHandler extends CommandHandler
{
    public function __construct(private ProcessLauncher $launcher, private DriverRunStore $runs) {}

    /**
     * Creates the process for the agent's running turn and starts its program once it is saved.
     *
     * @param  Actor  $actor
     * @param  CreateBackgroundProcessData  $data
     * @return Generator<int, StartProcessCommand, mixed, Process>
     */
    public function handle(Actor $actor, CreateBackgroundProcessData $data): Generator
    {
        $refusal = ProcessRefused::noContainer();
        $run = $this->runs->openRunOfActor($actor->getKey())->getOrThrow($refusal);

        if (! $this->launcher->canStartFor($actor->getKey())) {
            throw $refusal;
        }

        $process = Process::createInBackground($actor, $run, $data);

        yield new StartProcessCommand($process->id);

        return $process;
    }
}
