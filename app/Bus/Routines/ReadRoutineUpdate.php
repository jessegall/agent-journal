<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineUpdate;
use App\Resolvers\Bus\RoutineUpdateResolver;
use App\Resolvers\Bus\Scopes\RoutineUpdateScope;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(RoutineUpdate::class, [
    new RoutineUpdateScope(new EntryValue('updates')),
])]

// ----------[ Class ]----------

final readonly class ReadRoutineUpdate
{
    /**
     * @param  RoutineUpdateResolver<Option<RoutineUpdate>>  $update
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION), Locked]
        private RoutineUpdateResolver $update,

    ) {}

    /**
     * @return Option<RoutineUpdate>
     */
    public function read(): Option
    {
        return $this->entry->resolve();
    }
}
