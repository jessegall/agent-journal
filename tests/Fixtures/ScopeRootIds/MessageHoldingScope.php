<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScopeRootIds;

use App\Inboxes\Models\Inbox;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * A scope that keeps the inbox holding the message its source names: it reads a message's id, and a message is no root.
 */
final readonly class MessageHoldingScope implements SourcedScope
{
    use RestrictsBySourceValue;

    protected static function conventionalPath(): string
    {
        return 'messageId';
    }

    public function predicate(): string
    {
        return 'holdingMessage';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string');
    }
}
