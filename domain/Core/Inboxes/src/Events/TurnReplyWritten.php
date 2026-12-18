<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;

/**
 * An agent's turn ended with its reply, written as a message in the inbox the turn worked in.
 */
final readonly class TurnReplyWritten implements MessageEvent
{
    /**
     * @param  string  $inboxId
     * @param  RunOrigin  $origin
     * @param  string  $messageId
     * @param  Option<string>  $turnId  the turn the reply ended; none for a reply of no known turn
     * @param  list<string>  $coveredIds  the questions shown in the turn that the reply answered
     */
    public function __construct(
        public string $inboxId,
        public RunOrigin $origin,
        public string $messageId,
        public array $coveredIds,
        public Option $turnId = new None(),
    ) {}
}
