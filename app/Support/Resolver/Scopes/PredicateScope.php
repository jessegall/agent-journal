<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records the model's own named predicate keeps, one that takes nothing, such as active: what a resolver's
 * narrowing is made of when the state is no status or type.
 */
final readonly class PredicateScope implements Scope
{
    public function __construct(private string $predicate) {}

    public function predicate(): string
    {
        return $this->predicate;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate}();
    }
}
