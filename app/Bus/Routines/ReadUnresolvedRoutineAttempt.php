<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Models\RoutineAttempt;
use App\Resolvers\Bus\RoutineAttemptResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

final readonly class ReadUnresolvedRoutineAttempt
{
    /**
     * @param  RoutineAttemptResolver<Option<RoutineAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(RoutineAttemptResolver::UNRESOLVED_FOR, entryId: 'selection.id')]
        private RoutineAttemptResolver $attempt,

    ) {}

    public function exists(): bool
    {
        return $this->attempt->exists();
    }
}
