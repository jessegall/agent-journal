<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * Something of a draft was filled in, changed or taken out.
 */
final readonly class AutomationDraftChanged implements AutomationDraftEvent
{
    public function __construct(public string $draftId, public string $place) {}
}
