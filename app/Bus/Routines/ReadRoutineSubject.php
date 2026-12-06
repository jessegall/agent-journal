<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineRun;
use App\Resolvers\Bus\RoutineRunResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\SourcedPredicateScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineRun::class, [
    new SourcedPredicateScope('forSubject', new EntryValue('subject'), RoutineSubject::class),
])]

final readonly class ReadRoutineSubject
{
    /**
     * @param  RoutineRunResolver<Option<RoutineRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Lock]
        private RoutineRunResolver $run,

    ) {}

    /**
     * @return Option<RoutineRun>
     */
    public function read(): Option
    {
        return $this->run->resolve();
    }
}
