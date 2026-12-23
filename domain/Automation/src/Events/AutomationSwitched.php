<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use Domain\Automation\Enums\AutomationStatus;

/**
 * An automation was switched on or off.
 */
final readonly class AutomationSwitched implements AutomationEvent
{
    public function __construct(public string $automationId, public string $place, public AutomationStatus $status) {}
}
