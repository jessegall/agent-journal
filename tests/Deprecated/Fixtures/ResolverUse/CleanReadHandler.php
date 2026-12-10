<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverUse;

use App\Deprecated\Resolvers\Inboxes\InboxResolver;

/**
 * Uses the record it resolves, read once: no finding.
 */
final readonly class CleanReadHandler
{
    public function __construct(private InboxResolver $inbox) {}

    public function rename(string $label): void
    {
        $inbox = $this->inbox->resolve();
        $inbox->rename($label);
    }
}
