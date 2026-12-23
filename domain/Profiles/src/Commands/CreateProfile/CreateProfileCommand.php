<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CreateProfile;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Creates a profile with the next profile number.
 *
 * @extends ProfileCommand<ProfileResource>
 */
final readonly class CreateProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  CreateProfileData  $data
     * @param  Option<string>  $reason  why an agent needs the addresses in it, for the user who decides about them
     */
    public function __construct(
        public CreateProfileData $data,
        public Option $reason = new None(),
    ) {}
}
