<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * What came of a change could not be written in the chat of the agent that prepared it.
 */
final readonly class ChangeOutcomeUnwritten implements BusMessage
{
    /**
     * @param  string  $actorId  the agent that prepared the change
     * @param  string  $source  the change, as a record
     * @param  string  $line  what the agent reads
     * @param  string  $writerId  the owner who decided
     */
    public function __construct(
        public string $actorId,
        public string $source,
        public string $line,
        public string $writerId,
    ) {}
}
