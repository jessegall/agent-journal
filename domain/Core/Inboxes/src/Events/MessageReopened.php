<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An actor opened a message it had read before.
 */
final readonly class MessageReopened implements BusMessage
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  string  $readerId
     * @param  list<string>  $outsideWordsReaderIds  the reader when someone from outside wrote the message, else empty
     */
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public string $readerId,
        public array $outsideWordsReaderIds = [],
    ) {}
}
