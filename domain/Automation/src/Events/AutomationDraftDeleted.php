<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * A draft is gone: it was deleted, or it became an automation.
 */
final readonly class AutomationDraftDeleted implements AutomationDraftEvent
{
    public function __construct(public string $draftId, public string $place) {}
}
