<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the oldest chats, at most the number given, oldest first.
 */
final readonly class OldestScope implements Scope
{
    public function __construct(private int $limit) {}

    public function predicate(): string
    {
        return 'oldestUpTo';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}($this->limit);
    }
}
