<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordEvidenceReads;

use App\Agents\Dtos\EvidenceRange;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\ShellCommand;

/**
 * Records what an output read showed the current actor of one run, one receipt per envelope or byte range.
 *
 * @extends ShellCommand<int>
 */
#[Authorize(ProcessPolicy::class, AccessType::Create)]
final readonly class RecordEvidenceReadsCommand extends ShellCommand
{
    /**
     * @param  list<EvidenceRange>  $ranges
     * @param  int  $shownRevision  the revision of the run's result the read showed, 0 before any result
     */
    public function __construct(public string $processRunId, public array $ranges, public int $shownRevision) {}
}
