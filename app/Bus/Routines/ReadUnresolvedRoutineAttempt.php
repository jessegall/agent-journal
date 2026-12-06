<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineAttempt;
use App\Resolvers\Bus\RoutineAttemptResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SourcedPredicateScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineAttempt::class, [
    new SourcedPredicateScope('unresolvedFor', new Bind('selection.id'), 'string'),
])]

final readonly class ReadUnresolvedRoutineAttempt
{
    /**
     * @param  RoutineAttemptResolver<Option<RoutineAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Lock]
        private RoutineAttemptResolver $attempt,

    ) {}

    public function exists(): bool
    {
        return $this->attempt->exists();
    }
}
