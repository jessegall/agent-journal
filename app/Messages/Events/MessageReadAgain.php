<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A reader read a message it had read before.
 */
final readonly class MessageReadAgain implements MessageEvent
{
    use DefersUntilCommit;

    public function __construct(public string $messageId, public string $readerId) {}
}
