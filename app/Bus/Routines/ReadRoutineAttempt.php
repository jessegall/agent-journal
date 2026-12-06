<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineAttempt;
use App\Resolvers\Bus\RoutineAttemptResolver;
use App\Resolvers\Bus\Scopes\RoutineAttemptScope;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineAttempt::class, [
    new RoutineAttemptScope(new EntryValue('attempt')),
])]

// ----------[ Class ]----------

final readonly class ReadRoutineAttempt
{
    /**
     * @param  RoutineAttemptResolver<Option<RoutineAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Locked]
        private RoutineAttemptResolver $attempt,

    ) {}

    /**
     * @return Option<RoutineAttempt>
     */
    public function read(): Option
    {
        return $this->entry->resolve();
    }
}
