<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;

/**
 * The page of records its source gives, for a paginated reader: it narrows nothing, so it fits every model, and the
 * paginator reads its page of the records the other scopes keep.
 */
final readonly class PageScope implements SourcedScope
{
    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return '';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void {}
}
