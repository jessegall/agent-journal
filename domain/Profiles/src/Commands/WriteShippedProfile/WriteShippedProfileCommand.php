<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\WriteShippedProfile;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\CreateProfileData;

/**
 * Writes a profile the journal ships as this version ships it: creates it, or brings it in line.
 *
 * @extends ProfileCommand<null>
 */
#[InternalCommand]
final readonly class WriteShippedProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $shippedKey,
        public CreateProfileData $data,
    ) {}
}
