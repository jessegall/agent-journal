<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Contracts;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\ResolverContext;

/**
 * One restriction a resolver's read declares, such as the target project or the signed-in actor, applied through the
 * model's own named predicate.
 *
 * @deprecated
 */
interface Scope
{
    /**
     * The name of the Eloquent scope a model declares for this scope to fit it, such as ownedBy or inProject; empty
     * for a scope that fits every model.
     */
    public function predicate(): string;

    /**
     * Narrows the query to the records this scope keeps, through the model's predicate and the value the running entry
     * gives.
     *
     * @param  JournalBuilder<*>  $query
     */
    public function restrict(JournalBuilder $query, ResolverContext $context): void;
}
