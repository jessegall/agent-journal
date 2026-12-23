<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\UpdateProfile;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Changes a profile. What its agents may use of other parts of the journal stays, unless the user changes it on the page.
 *
 * @extends ProfileCommand<ProfileResource>
 */
final readonly class UpdateProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        public UpdateProfileData $data,
        public bool $changesGrants = false,
    ) {}
}
