<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ResolverContext;

/**
 * One restriction a resolver's read declares, such as the target project or the signed-in actor; the subject resolver
 * it applies to implements the contract it names, which holds the model's own predicate for it.
 */
interface Scope
{
    /**
     * The contract a subject resolver implements to be read under this scope.
     *
     * @return class-string
     */
    public function subjectContract(): string;

    /**
     * Narrows the query to the records this scope keeps, with the subject's own predicate and the value the running
     * entry gives.
     *
     * @param  JournalBuilder<*>  $query
     * @param  class-string  $subject  the subject resolver reading the query, which implements subjectContract()
     */
    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void;
}
