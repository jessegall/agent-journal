<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An error of the journal was recorded, for the agents that are told of errors and are not switched off.
 */
final readonly class JournalErrorNoticed implements BusMessage
{
    /**
     * @param  list<string>  $actorIds  the agents the error is for
     */
    public function __construct(public array $actorIds) {}
}
