<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\MeetTaskWaits;

use Domain\Tasks\Commands\TaskCommand;

/**
 * Notes that what tasks waited for happened, and opens each task that waits for nothing else.
 *
 * @extends TaskCommand<null>
 */
final readonly class MeetTaskWaitsCommand extends TaskCommand
{
    public function __construct(public string $type, public string $subjectId, public string $line) {}
}
