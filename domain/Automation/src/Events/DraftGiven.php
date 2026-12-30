<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An automation draft was given to the agent of its chat.
 */
final readonly class DraftGiven implements BusMessage
{
    /**
     * @param  string  $actorId  the agent it is for
     * @param  string  $source  what it is about; a newer one of it replaces one not read yet
     * @param  string  $line
     */
    public function __construct(public string $actorId, public string $source, public string $line) {}
}
