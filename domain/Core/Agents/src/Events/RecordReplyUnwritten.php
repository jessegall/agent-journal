<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * What came of a record could not be written in a chat, so its agent is told.
 */
final readonly class RecordReplyUnwritten implements BusMessage
{
    public function __construct(public string $actorId, public string $record, public string $line) {}
}
