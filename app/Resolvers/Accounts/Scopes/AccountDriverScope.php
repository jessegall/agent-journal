<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the accounts of the driver that the account its source names signs in to, that account among them.
 */
final readonly class AccountDriverScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return 'ofDriverOfAccount';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return false;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string');
    }
}
