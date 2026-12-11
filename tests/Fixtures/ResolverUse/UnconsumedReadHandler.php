<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverUse;

use App\Deprecated\Resolvers\Inboxes\InboxResolver;

/**
 * Resolves a record only to be refused when it is missing, and throws the record away.
 */
final readonly class UnconsumedReadHandler
{
    public function __construct(private InboxResolver $inbox) {}

    public function rename(): void
    {
        $this->inbox->resolve();
    }
}
