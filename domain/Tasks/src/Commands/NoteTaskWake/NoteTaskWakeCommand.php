<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\NoteTaskWake;

use Domain\Tasks\Commands\TaskCommand;

/**
 * Notes that an agent finished a turn after it was woken for the tasks it left started.
 *
 * @extends TaskCommand<null>
 */
final readonly class NoteTaskWakeCommand extends TaskCommand
{
    public function __construct(public string $actorId) {}
}
