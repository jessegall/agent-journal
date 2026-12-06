<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineEntry;
use App\Resolvers\Bus\RoutineEntryResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use PhpOption\Option;

final readonly class ReadRoutineEntryId
{
    /**
     * @param  RoutineEntryResolver<Option<RoutineEntry>>  $entry
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Bind('selection.id'), Lock]
        private RoutineEntryResolver $entry,

    ) {}

    /**
     * @return Option<RoutineEntry>
     */
    public function read(): Option
    {
        return $this->entry->resolve();
    }
}
