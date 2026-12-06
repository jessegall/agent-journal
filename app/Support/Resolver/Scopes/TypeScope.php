<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;
use BackedEnum;

/**
 * Keeps the records of the type, through the model's ofType predicate, whose parameter names the model's own type.
 */
final readonly class TypeScope implements Scope
{
    public function __construct(public BackedEnum $type) {}

    public function predicate(): string
    {
        return 'ofType';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}($this->type);
    }
}
