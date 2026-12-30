<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * The live turn and attempt a state resumes a run in.
 */
final class RunContinuation extends JournalDto
{
    public function __construct(
        public readonly RunOrigin $origin,
        public readonly int $version,
    ) {}
}
