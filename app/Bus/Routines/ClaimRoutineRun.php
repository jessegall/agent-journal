<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\RoutineStatus;
use App\Resolvers\Bus\RoutineRunResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineRun::class, [
    new IdScope(new EntryValue('run.id')),
])]

// ----------[ Class ]----------

final readonly class ClaimRoutineRun
{
    /**
     * @param  RoutineRunResolver<Option<RoutineRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Locked]
        private RoutineRunResolver $run,

    ) {}

    /**
     * @return Option<RoutineRun>
     */
    public function claim(): Option
    {
        $run = $this->run->resolve()->filter(static fn (RoutineRun $record): bool => $record->status->isRunnable());

        $record = $run->getOrElse(null);

        if ($record === null) {
            return $run;
        }

        if ($record->status !== RoutineStatus::Undoing) {
            $record->claim();
        }

        return $run;
    }
}
