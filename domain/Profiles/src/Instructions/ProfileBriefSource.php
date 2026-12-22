<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Instructions\InstructionsDomain;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Override;

/**
 * The brief of the profile an agent is on, the last of the journal's text; none for an agent on no profile or with an
 * empty brief.
 */
#[RequiresOptionalDomain(InstructionsDomain::class)]
final readonly class ProfileBriefSource implements InstructionSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        foreach (Profile::query()->forAgent($actor->actorId())->option() as $profile) {
            return iterator_to_array(self::briefOf($profile->asResource()), false);
        }

        return [];
    }

    /**
     * The profile's brief as a piece of instructions; none while it is empty.
     *
     * @param  ProfileResource  $profile
     * @return Option<Instruction>
     */
    public static function briefOf(ProfileResource $profile): Option
    {
        $isEmpty = Option::fromValue(trim($profile->brief))->isEmpty();

        if ($isEmpty) {
            return None::create();
        }

        $brief = new Instruction('profile', InstructionSection::Brief, $profile->brief, $profile->textActorId);

        return new Some($brief);
    }
}
