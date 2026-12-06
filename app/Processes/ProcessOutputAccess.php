<?php

declare(strict_types=1);

namespace App\Processes;

use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessOutputResolver;

/**
 * Finds the run behind an output number for the calling actor: a number that is unknown and one of a run the caller
 * may not read are refused the same way, so a caller learns nothing about another actor's output.
 */
final readonly class ProcessOutputAccess
{
    /**
     * @throws OutputNumberUnknown
     */
    public function runOf(int $number): ProcessRun
    {
        $output = ProcessOutputResolver::byNumber($number)->optional()->resolve()->getOrElse(null);
        $run = $this->run($output);

        return $run ?? throw OutputNumberUnknown::number($number);
    }

    private function run(ProcessOutput|null $output): ProcessRun|null
    {
        if ($output === null) {
            return null;
        }

        return ProcessRun::query()->whereKey($output->process_run_id)->first();
    }
}
