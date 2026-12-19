<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AddHiddenProfileAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Puts an agent a part of the journal brings on that part's hidden profile, made with these values or brought up to
 * them. A hidden profile is one the journal uses itself: no list offers it and nobody changes it by hand.
 *
 * @extends ProfileCommand<ProfileResource>
 */
final readonly class AddHiddenProfileAgentCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $key,
        #[Target(Actor::class)]
        public string $agentActorId,
        public CreateProfileData $data,
    ) {}
}
