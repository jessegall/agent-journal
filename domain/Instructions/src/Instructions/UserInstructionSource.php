<?php

declare(strict_types=1);

namespace Domain\Instructions\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionSource;
use Domain\Instructions\Models\UserInstruction;
use Override;

/**
 * The pieces of instructions users wrote that are switched on, the same for every actor.
 */
final readonly class UserInstructionSource implements InstructionSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        return UserInstruction::offeredQuery()->followed()->get()->map->asInstruction()->values()->all();
    }
}
