<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\UpdateShellSegment;

use App\Engine\Bus\Command;
use App\Engine\Shell\Data\UpdateShellSegmentData;

/**
 * Records that a wrapped segment started or stopped.
 */
final readonly class UpdateShellSegmentCommand extends Command
{
    public function __construct(
        public string $segmentId,
        public UpdateShellSegmentData $data,
    ) {}
}
