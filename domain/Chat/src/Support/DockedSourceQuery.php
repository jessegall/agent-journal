<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Contracts\Docking\DockedSourceQuery as DockedSourceQueryContract;
use Domain\Chat\Resolvers\DockEntryResolver;
use Domain\Chat\Support\Cards\DockIdentity;

/**
 * A source is docked while some chat holds a entry of it.
 */
final readonly class DockedSourceQuery implements DockedSourceQueryContract
{
    private const int INBOX_LIMIT = 100;

    public function __construct(#[Resolver]
        private DockEntryResolver $dockEntryResolver) {}

    public function isDocked(DockIdentity $source): bool
    {
        return $this->dockEntryResolver->isSourceDocked($source)->resolve();
    }

    public function inboxesDocking(DockIdentity $source): array
    {
        return $this->dockEntryResolver->inboxIdsDocking($source, self::INBOX_LIMIT)->resolve();
    }
}
