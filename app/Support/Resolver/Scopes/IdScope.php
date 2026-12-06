<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Contracts\ScopeSource;

/**
 * Keeps the records with the id, or the ids, its source gives.
 */
final readonly class IdScope implements Scope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return SubjectResolver::class;
    }
}
