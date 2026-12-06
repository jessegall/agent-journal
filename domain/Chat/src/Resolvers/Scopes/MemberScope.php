<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the chats in which an actor is an active member; the actor is read at the given path of what the method is
 * handed.
 */
final readonly class MemberScope implements Scope
{
    public function __construct(private string $path) {}

    public function predicate(): string
    {
        return 'attachedTo';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}($context->value(new Bind($this->path)));
    }
}
