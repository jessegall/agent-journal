<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * The name, time or action of an automation changed.
 */
final readonly class AutomationUpdated implements AutomationEvent
{
    public function __construct(public string $automationId, public string $place) {}
}
