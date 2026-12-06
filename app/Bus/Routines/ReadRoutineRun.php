<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineRun;
use App\Resolvers\Bus\RoutineRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use PhpOption\Option;

final readonly class ReadRoutineRun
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
    public function read(): Option
    {
        return $this->run->resolve();
    }
}
