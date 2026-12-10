<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CreateProfile;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\CreateProfileData;

/**
 * Creates a profile with the next profile number.
 */
final readonly class CreateProfileCommand extends ProfileCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public CreateProfileData $data,
    ) {}
}
