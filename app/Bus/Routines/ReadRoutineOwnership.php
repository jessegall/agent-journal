<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineEntry;
use App\Resolvers\Bus\RoutineEntryResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

final readonly class ReadRoutineOwnership
{
    /**
     * @param  RoutineEntryResolver<Option<RoutineEntry>>  $entry
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('selection.id'), Scoped(RoutineEntryResolver::ON_WRITER)]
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
