<?php

declare(strict_types=1);

namespace Domain\Profiles\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * The name of the profile the agent is on; none for an agent on no profile.
 */
final readonly class ProfileNamePlaceholder implements InstructionPlaceholder
{
    #[Override]
    public function key(): string
    {
        return 'profile.name';
    }

    #[Override]
    public function description(): string
    {
        return __('profiles.instructions.placeholders.profile_name');
    }

    #[Override]
    public function valueFor(Actor $actor): Option
    {
        return Profile::query()
            ->forAgent($actor->actorId())
            ->option()
            ->map(static fn (Profile $profile): string => $profile->name);
    }
}
