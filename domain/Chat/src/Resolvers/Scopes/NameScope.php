<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records of exactly this name, through the model's named predicate.
 */
final readonly class NameScope implements Scope
{
    public function __construct(public string $name) {}

    public function predicate(): string
    {
        return 'named';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}($this->name);
    }
}
