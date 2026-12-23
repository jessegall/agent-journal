<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * An automation was deleted, with its runs.
 */
final readonly class AutomationDeleted implements AutomationEvent
{
    public function __construct(public string $automationId, public string $place) {}
}
