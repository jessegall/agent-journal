<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\MeetTaskWaits;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Commands\TaskCommand;

/**
 * Notes that what tasks waited for happened, and opens each task that waits for nothing else.
 *
 * @extends TaskCommand<null>
 */
final readonly class MeetTaskWaitsCommand extends TaskCommand
{
    /**
     * @param  string  $type
     * @param  list<string>  $subjectIds
     * @param  string  $line
     * @param  Option<list<string>>  $waiterActorIds  only the waits these actors asked for; all when left out
     */
    public function __construct(
        public string $type,
        public array $subjectIds,
        public string $line,
        public Option $waiterActorIds = new None(),
    ) {}
}
