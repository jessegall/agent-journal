<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AttachTaskStartWait;

use App\Actors\ActorReference;
use App\Bus\Command;

/**
 * Puts a kept wait to start a task on its agent's running stacks, with the prerequisites it waits on; only the wait's
 * recording runs it.
 *
 * @extends Command<null>
 */
final readonly class AttachTaskStartWaitCommand extends Command
{
    /**
     * @param  list<string>  $unmet
     */
    public function __construct(
        public string $waitId,
        public string $taskId,
        public int $taskNumber,
        public ActorReference $agent,
        public array $unmet,
    ) {}
}
