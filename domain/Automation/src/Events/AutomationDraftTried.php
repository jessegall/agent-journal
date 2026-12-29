<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * A draft now has the automation that runs its trial.
 */
final readonly class AutomationDraftTried implements AutomationDraftEvent
{
    public function __construct(public string $draftId, public string $place) {}
}
