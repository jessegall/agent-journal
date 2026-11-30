<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\Runs\ProcessOutput;
use App\Models\Runs\ProcessRun;
use App\Processes\Exceptions\OutputNumberUnknown;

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
        $output = ProcessOutput::findByNumber($number);
        $run = $output === null ? null : ProcessRun::query()->whereKey($output->process_run_id)->first();

        return $run ?? throw OutputNumberUnknown::number($number);
    }
}
