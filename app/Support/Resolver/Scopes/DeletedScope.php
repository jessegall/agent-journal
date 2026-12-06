<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the deleted records, or those not deleted, through the model's deleted predicate.
 */
final readonly class DeletedScope implements Scope
{
    public function __construct(public bool $isDeleted) {}

    public function predicate(): string
    {
        return 'deleted';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}($this->isDeleted);
    }
}
