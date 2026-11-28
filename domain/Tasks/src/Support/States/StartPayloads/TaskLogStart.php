<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States\StartPayloads;

use App\Stacks\Contracts\StartPayload;

/**
 * A task whose work is due a log line: its id and its number.
 */
final readonly class TaskLogStart implements StartPayload
{
    public function __construct(public string $taskId, public int $number) {}
}
