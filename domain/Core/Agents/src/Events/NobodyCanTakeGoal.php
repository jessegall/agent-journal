<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * No agent qualifies for the work of a record.
 */
final readonly class NobodyCanTakeGoal implements BusMessage
{
    public function __construct(public RecordReference $record) {}
}
