<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineEntry;
use App\Resolvers\Bus\RoutineEntryResolver;
use App\Resolvers\Bus\Scopes\RoutineStreamScope;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineEntry::class, [
    new RoutineStreamScope('selection'),
])]

final readonly class ReadRoutineEntry
{
    /**
     * @param  RoutineEntryResolver<Option<RoutineEntry>>  $entry
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::OPTIONAL), Lock]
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
