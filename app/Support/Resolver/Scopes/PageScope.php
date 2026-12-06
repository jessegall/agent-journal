<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the page of records its source asks for, such as the page a list shows.
 */
final readonly class PageScope implements SourcedScope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return SubjectResolver::class;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    /**
     * A page narrows nothing: the paginator reads its page of the records the other scopes keep.
     */
    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void {}
}
