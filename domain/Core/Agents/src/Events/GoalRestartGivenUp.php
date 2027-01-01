<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * The agent that held the goal of the record did not come back after the last try.
 */
final readonly class GoalRestartGivenUp implements BusMessage
{
    public function __construct(public RecordReference $record) {}
}
