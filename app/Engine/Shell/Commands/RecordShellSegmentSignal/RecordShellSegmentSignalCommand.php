<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordShellSegmentSignal;

use App\Engine\Bus\Command;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;

/**
 * Records that a wrapped segment started or stopped.
 *
 * @extends Command<null>
 */
final readonly class RecordShellSegmentSignalCommand extends Command
{
    public function __construct(
        public string $segmentId,
        public RecordShellSegmentSignalData $data,
    ) {}
}
