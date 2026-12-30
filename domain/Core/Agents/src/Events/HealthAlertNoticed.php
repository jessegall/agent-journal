<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An alert on the health of the journal is for the agents that work on its code.
 */
final readonly class HealthAlertNoticed implements BusMessage
{
    /**
     * @param  list<string>  $actorIds  the agents that are told
     * @param  string  $record  the alert
     * @param  string  $line
     */
    public function __construct(public array $actorIds, public string $record, public string $line) {}
}
