<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Run;

use App\Bus\Contracts\Pipe;
use App\Support\Run\PendingAdmission;
use App\Support\Run\RunStart;

/**
 * Takes the admission the command was named.
 */
final readonly class NameAdmission implements Pipe
{
    public function handle(RunStart $start): PendingAdmission
    {
        return $start->admission($start->admissionId);
    }
}
