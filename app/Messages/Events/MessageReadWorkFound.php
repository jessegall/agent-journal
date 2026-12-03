<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Data\StackTarget;

final readonly class MessageReadWorkFound implements MessageEvent
{
    use DefersUntilCommit;

    public function __construct(public StackTarget $target, public string $inboxId, public string $messageId) {}
}
