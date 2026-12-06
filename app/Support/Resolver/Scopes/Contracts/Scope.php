<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Contracts;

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
}
