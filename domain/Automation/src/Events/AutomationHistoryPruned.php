<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * Names the runs removed from an automation's history.
 */
final readonly class AutomationHistoryPruned implements AutomationEvent
{
    /**
     * @param  string  $automationId
     * @param  string  $place
     * @param  list<string>  $runIds
     */
    public function __construct(
        public string $automationId,
        public string $place,
        public array $runIds,
    ) {}
}
