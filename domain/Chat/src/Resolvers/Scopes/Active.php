<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Contracts\ClassScope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records that are active, such as an inbox that is not being removed, through the model's active predicate.
 */
final readonly class Active implements ClassScope
{
    public function predicate(): string
    {
        return 'active';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}();
    }
}
