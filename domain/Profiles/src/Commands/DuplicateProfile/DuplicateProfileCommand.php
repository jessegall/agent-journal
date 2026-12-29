<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DuplicateProfile;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\DuplicateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Creates a copy of a profile, with the next profile number, to start another profile from.
 *
 * @extends ProfileCommand<ProfileResource>
 */
#[PageCommand]
#[Policy(Profile::class, Authorize::Read)]
final readonly class DuplicateProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        public DuplicateProfileData $data = new DuplicateProfileData(),
    ) {}
}
