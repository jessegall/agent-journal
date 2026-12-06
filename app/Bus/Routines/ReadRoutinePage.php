<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineRun;
use App\Resolvers\Bus\RoutineRunResolver;
use App\Resolvers\Bus\Scopes\RoutineScanScope;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use Illuminate\Support\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineRun::class, [
    new RoutineScanScope(new EntryValue('page')),
])]

// ----------[ Class ]----------

final readonly class ReadRoutinePage
{
    /**
     * @param  RoutineRunResolver<Collection<int, RoutineRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::COLLECTION)]
        private RoutineRunResolver $runs,

    ) {}

    /**
     * @return Collection<int, RoutineRun>
     */
    public function read(): Collection
    {
        return $this->runs->resolve();
    }
}
