<?php

declare(strict_types=1);

namespace App\Processes\Commands\MoveOutputOn;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

/**
 * Takes the run's numbered output, or makes it, and moves it on.
 */
final readonly class MoveOutputOnHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Load('processOutputs')]
        #[Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(MoveOutputOnCommand $command): int
    {
        $run = $this->run->resolve();

        $output = Option::fromValue($run->processOutputs->first())->getOrCall($run->createProcessOutput(...));

        $output->moveOn($command->waitedSeconds);

        return $output->number;
    }
}
