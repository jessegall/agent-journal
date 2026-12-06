<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineRun;
use App\Resolvers\Bus\RoutineRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use PhpOption\Option;

final readonly class ClaimRoutineRun
{
    /**
     * @param  RoutineRunResolver<Option<RoutineRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Bind('selection.id'), Lock]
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
