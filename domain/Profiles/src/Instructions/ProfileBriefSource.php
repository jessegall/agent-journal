<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
        $briefs = Profile::query()->forAgent($actor->getKey())->option()->flatMap(self::briefOf(...));

        foreach ($briefs as $brief) {
            return [
                $brief,
            ];
        }

        return [];
    }

    /**
     * The profile's brief as a piece of instructions; none while it is empty.
     *
     * @param  Profile  $profile
     * @return Option<Instruction>
     */
    public static function briefOf(Profile $profile): Option
    {
        $isEmpty = Option::fromValue(trim($profile->brief))->isEmpty();

        if ($isEmpty) {
            return None::create();
        }

        $brief = Instruction::from([
            'key' => 'profile',
            'section' => InstructionSection::Brief,
            'text' => $profile->brief,
            'authorId' => $profile->text_actor_id,
        ]);

        return new Some($brief);
    }
}
