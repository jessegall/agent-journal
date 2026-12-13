<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionFilter;
use App\Engine\Instructions\Dtos\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Leaves out the pieces the agent's profile switched off; the project's own text is never left out.
 */
final readonly class ProfileInstructionFilter implements InstructionFilter
{
    private const array SWITCHABLE = [
        InstructionSection::Journal,
        InstructionSection::Domain,
        InstructionSection::User,
    ];

    #[Override]
    public function rejects(Actor $actor, Instruction $instruction): bool
    {
        if (! in_array($instruction->section, self::SWITCHABLE, true)) {
            return false;
        }

        return Profile::query()->ofAgent($actor->getKey())->option()->filter(static fn (Profile $profile): bool => $profile->excludes($instruction->key))->isDefined();
    }
}
