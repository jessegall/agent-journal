<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Run;

use App\Api\Processes\ProcessApi;
use App\Bus\Contracts\Pipe;
use App\Processes\AgentRunReplyService;
use App\Processes\Data\CommandReport;
use App\Support\Run\ForegroundAttachment;
use App\Support\Run\PendingAdmission;
use App\Support\Run\RunCustodian;

/**
 * Runs the admission under the host's custodian and waits on it in the foreground, as the session's bridge asks.
 */
final readonly class AwaitInForeground implements Pipe
{
    public function __construct(private ProcessApi $processes, private AgentRunReplyService $replies) {}

    public function handle(PendingAdmission $admission): CommandReport
    {
        $custodian = new RunCustodian((string) getenv(ForegroundAttachment::CUSTODIAN_VARIABLE));

        return new ForegroundAttachment($this->processes, $custodian, $this->replies)->report($admission->admissionId);
    }
}
