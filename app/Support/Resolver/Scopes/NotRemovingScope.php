<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records that are not being removed, through the model's notRemoving predicate.
 */
final readonly class NotRemovingScope implements Scope
{
    public function predicate(): string
    {
        return 'notRemoving';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}();
    }
}
