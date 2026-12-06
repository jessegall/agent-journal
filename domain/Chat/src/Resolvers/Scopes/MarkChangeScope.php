<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the mark of the source a mark change is about, in the chat that change names.
 */
final readonly class MarkChangeScope implements Scope
{
    public function predicate(): string
    {
        return 'ofChange';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}($context->value(new Bind('change')));
    }
}
