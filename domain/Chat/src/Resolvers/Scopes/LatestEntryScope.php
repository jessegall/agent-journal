<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the newest chat entry of the inbox a command names.
 */
final readonly class LatestEntryScope implements Scope
{
    public function predicate(): string
    {
        return 'newestInInbox';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}($context->value(new Bind('inboxId')));
    }
}
