<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordShellSegmentRuns;

use App\Engine\Bus\Command;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;

/**
 * Records when the wrapped segments of one shell line started and stopped.
 *
 * @extends Command<null>
 */
final readonly class RecordShellSegmentRunsCommand extends Command
{
    public function __construct(public RecordShellSegmentRunsData $data) {}
}
