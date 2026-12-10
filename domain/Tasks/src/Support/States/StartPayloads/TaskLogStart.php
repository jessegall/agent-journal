<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\States\StartPayloads;

use App\States\Contracts\StartPayload;

/**
 * A task whose work is due a log line: its id and its number.
 *
 * @deprecated
 */
final readonly class TaskLogStart implements StartPayload
{
    public function __construct(public string $taskId, public int $number) {}
}
