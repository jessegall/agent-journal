<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DeleteProfile;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Models\Profile;

/**
 * Deletes a profile.
 */
final readonly class DeleteProfileCommand extends ProfileCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Profile::class)]
        public string $profileId,
    ) {}
}
