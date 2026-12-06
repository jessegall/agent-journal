<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

final readonly class SourcedPredicateScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(private string $predicate, Bind $source, private string $type)
    {
        $this->source = $source;
    }

    public function predicate(): string
    {
        return $this->predicate;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, $this->type);
    }
}
