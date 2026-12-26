<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * An automation was deleted, with its runs.
 */
final readonly class AutomationDeleted implements AutomationEvent
{
    /**
     * @param  string  $automationId
     * @param  string  $place
     * @param  list<string>  $waitingActorIds
     */
    public function __construct(
        public string $automationId,
        public string $place,
        public array $waitingActorIds = [],
    ) {}
}
