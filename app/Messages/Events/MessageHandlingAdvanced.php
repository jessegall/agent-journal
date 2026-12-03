<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Messages\Contracts\MessageHandlingEvent;

/**
 * A message's handling moved to its next revision.
 */
final readonly class MessageHandlingAdvanced implements MessageEvent, MessageHandlingEvent
{
    use DefersUntilCommit;

    public function __construct(public string $messageId, public int $revision) {}
}
