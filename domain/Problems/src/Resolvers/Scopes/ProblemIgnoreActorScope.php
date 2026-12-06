<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Scopes;

use App\Support\Resolver\Scopes\ActorScope;

final readonly class ProblemIgnoreActorScope extends ActorScope
{
    public function predicate(): string
    {
        return 'withIgnoresBy';
    }
}
