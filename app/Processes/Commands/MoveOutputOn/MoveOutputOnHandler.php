<?php

declare(strict_types=1);

namespace App\Processes\Commands\MoveOutputOn;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use PhpOption\Option;

/**
 * Takes the run's numbered output, or makes it, and moves it on.
 *
 * @deprecated
 */
final readonly class MoveOutputOnHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('processOutputs')]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MoveOutputOnCommand $command): int
    {
        $run = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve();

        $output = Option::fromValue($run->processOutputs->first())->getOrCall($run->createProcessOutput(...));

        $output->moveOn($command->waitedSeconds);

        return $output->number;
    }
}
