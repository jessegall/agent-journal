<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Refreshes the search for automations that wait for words when their records change.
 */
final readonly class AutomationObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private SaidWordsCache $waiting, private WaitingMomentsCache $moments) {}

    /**
     * Invalidates the cached answer once an automation is saved.
     */
    public function saved(): void
    {
        $this->waiting->forget();
        $this->moments->forget();
    }

    /**
     * Invalidates the cached answer once an automation is removed.
     */
    public function deleted(): void
    {
        $this->waiting->forget();
        $this->moments->forget();
    }
}
