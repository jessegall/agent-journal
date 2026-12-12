<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CreateProfile;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\CreateProfileData;

/**
 * Creates a profile with the next profile number.
 */
final readonly class CreateProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateProfileData $data,
    ) {}
}
