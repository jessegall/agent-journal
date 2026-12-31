<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * What a user decided could not be written in the chat of the agent that waits for it.
 */
final readonly class OutcomeUnwritten implements BusMessage
{
    /**
     * @param  string  $actorId  the agent that waits
     * @param  string  $source  what was decided about, as a record
     * @param  string  $line  what the agent reads
     * @param  string  $writerId  the user who decided
     */
    public function __construct(
        public string $actorId,
        public string $source,
        public string $line,
        public string $writerId,
    ) {}
}
