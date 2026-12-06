<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the chat entry that shows the record a command names as its source.
 */
final readonly class SourceEntryScope implements Scope
{
    public function predicate(): string
    {
        return 'forSourceKey';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $source = $context->value(new Bind('source'));

        $query->{$this->predicate()}($source->type, $source->id);
    }
}
