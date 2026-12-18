<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AddProfileAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Makes an agent work by a profile, in place of the one it had.
 *
 * @extends ProfileCommand<ProfileResource>
 */
final readonly class AddProfileAgentCommand extends ProfileCommand
{
    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        #[Target(Actor::class)]
        public string $actorId,
    ) {}
}
