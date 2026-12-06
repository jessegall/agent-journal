<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineEntry;
use App\Resolvers\Bus\RoutineEntryResolver;
use App\Resolvers\Bus\Scopes\RoutineStreamScope;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineEntry::class, [
    new RoutineStreamScope(new EntryValue('position')),
])]

// ----------[ Class ]----------

final readonly class ReadRoutineEntry
{
    /**
     * @param  RoutineEntryResolver<Option<RoutineEntry>>  $entry
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Locked]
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
