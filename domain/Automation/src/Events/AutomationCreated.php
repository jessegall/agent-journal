<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * An automation was made.
 */
final readonly class AutomationCreated implements AutomationEvent
{
    public function __construct(public string $automationId, public string $place) {}
}
