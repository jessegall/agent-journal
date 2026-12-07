<?php

declare(strict_types=1);

namespace App\Shell\Commands\IssueEvidencePermit;

use App\Bus\Contracts\CommandHandler;
use App\Processes\EvidenceRunIssuer;
use App\Shell\Dtos\PermitLimit;
use App\Shell\Models\EvidencePermit;

final readonly class IssueEvidencePermitHandler implements CommandHandler
{
    public function __construct(private EvidenceRunIssuer $evidence) {}

    public function handle(IssueEvidencePermitCommand $command): EvidencePermit
    {
        $runner = $command->runner;

        $limits = new PermitLimit($command->byteCap, $command->secondsCap, $command->minutesValid);

        return $this->evidence->issue($command->line, $command->workingFolder, $runner, $limits);
    }
}
