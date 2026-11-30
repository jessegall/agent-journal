<?php

declare(strict_types=1);

namespace App\Pipes\Run;

use App\Api\Processes\ProcessApi;
use App\Bus\Contracts\Pipe;
use App\Support\Run\FetchedAdmission;
use App\Support\Run\ForegroundAttachment;
use App\Support\Run\RunCustodian;
use App\Values\CommandReport;

/**
 * Runs the admission under the host's custodian and waits on it in the foreground, as the session's bridge asks.
 */
final readonly class AwaitInForeground implements Pipe
{
    public function __construct(private ProcessApi $processes) {}

    public function handle(FetchedAdmission $admission): CommandReport
    {
        $custodian = new RunCustodian((string) getenv(ForegroundAttachment::CUSTODIAN_VARIABLE));

        return new ForegroundAttachment($this->processes, $custodian)->report($admission);
    }
}
