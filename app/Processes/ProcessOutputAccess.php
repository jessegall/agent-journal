<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessOutputResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

/**
 * Finds the run behind an output number for the calling actor: a number that is unknown and one of a run the caller
 * may not read are refused the same way, so a caller learns nothing about another actor's output.
 */
final readonly class ProcessOutputAccess
{
    public function __construct(
        #[Resolver]
        private ProcessOutputResolver $processOutputResolver,
        #[Resolver]
        private ProcessRunResolver $processRunResolver,
    ) {}

    /**
     * @throws OutputNumberUnknown
     */
    public function runOf(int $number): ProcessRun
    {
        $output = $this->processOutputResolver->byNumber($number)->optional()->resolve();
        $run = $output->flatMap($this->runOfOutput(...));
        $unknown = OutputNumberUnknown::number($number);

        return $run->getOrThrow($unknown);
    }

    /**
     * @return Option<ProcessRun>
     */
    private function runOfOutput(ProcessOutput $output): Option
    {
        return $this->processRunResolver->optionalById($output->process_run_id)->resolve();
    }
}
