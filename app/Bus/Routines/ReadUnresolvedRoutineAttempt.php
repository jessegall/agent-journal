<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineAttempt;
use App\Resolvers\Bus\RoutineAttemptResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\SourcedPredicateScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineAttempt::class, [
    new SourcedPredicateScope('unresolvedFor', new EntryValue('entry.id'), 'string'),
])]

final readonly class ReadUnresolvedRoutineAttempt
{
    /**
     * @param  RoutineAttemptResolver<Option<RoutineAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Locked]
        private RoutineAttemptResolver $attempt,

    ) {}

    public function exists(): bool
    {
        return $this->attempt->exists();
    }
}
