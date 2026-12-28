<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordShellSegmentRuns;

use App\Engine\Bus\Attributes\ChangesOwnRows;
use App\Engine\Bus\Command;
use App\Engine\Shell\Data\RecordShellSegmentRunsData;

/**
 * Records when the wrapped segments of one shell line started and stopped. They stand in the cache alone, so nothing can
 * have this command done again, which would lose what it raises.
 *
 * @extends Command<null>
 */
#[ChangesOwnRows]
final readonly class RecordShellSegmentRunsCommand extends Command
{
    public function __construct(public RecordShellSegmentRunsData $data) {}
}
