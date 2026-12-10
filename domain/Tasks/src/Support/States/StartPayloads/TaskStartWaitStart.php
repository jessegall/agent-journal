<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * What a wait to start a task begins with: the kept wait, its task and the prerequisites it was refused on.
 *
 * @deprecated
 */
final readonly class TaskStartWaitStart implements StartPayload
{
    /**
     * @param  list<string>  $unmet
     */
    public function __construct(
        public string $waitId,
        public string $taskId,
        public int $number,
        public array $unmet,
    ) {}
}
