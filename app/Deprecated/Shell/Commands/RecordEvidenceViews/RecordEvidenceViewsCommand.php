<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RecordEvidenceViews;

use App\Agents\Dtos\EvidenceRange;
use App\Deprecated\Shell\ShellCommand;

/**
 * Records what an output read showed the current actor of one run, one receipt per envelope or byte range.
 *
 * @extends ShellCommand<int>
 *
 * @deprecated
 */
final readonly class RecordEvidenceViewsCommand extends ShellCommand
{
    /**
     * @param  list<EvidenceRange>  $ranges
     * @param  int  $shownRevision  the revision of the run's result the read showed, 0 before any result
     */
    public function __construct(public string $processRunId, public array $ranges, public int $shownRevision) {}
}
