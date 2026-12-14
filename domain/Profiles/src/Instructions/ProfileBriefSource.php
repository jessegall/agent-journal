<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Dtos\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * The brief of the profile an agent is on, the last of the journal's text; none for an agent on no profile or with an
 * empty brief.
 */
final readonly class ProfileBriefSource implements InstructionSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        $briefs = Profile::query()->ofAgent($actor->getKey())->option()->filter(self::hasBrief(...))->map(self::pieceOf(...));

        foreach ($briefs as $brief) {
            return [
                $brief,
            ];
        }

        return [];
    }

    /**
     * Whether the profile has a brief.
     */
    private static function hasBrief(Profile $profile): bool
    {
        return trim($profile->brief) !== '';
    }

    /**
     * The profile's brief as a piece of instructions.
     */
    private static function pieceOf(Profile $profile): Instruction
    {
        return Instruction::from([
            'key' => 'profile',
            'section' => InstructionSection::Brief,
            'text' => $profile->brief,
            'authorId' => $profile->text_actor_id,
        ]);
    }
}
