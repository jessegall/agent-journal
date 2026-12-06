<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;
use BackedEnum;

/**
 * Keeps the records in the status, through the model's withStatus predicate, whose parameter names the model's own
 * status type.
 */
final readonly class StatusScope implements Scope
{
    public function __construct(public BackedEnum $status) {}

    public function predicate(): string
    {
        return 'withStatus';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $query->{$this->predicate()}($this->status);
    }
}
