<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\UpdateProfile;

use App\Engine\Bus\Attributes\Target;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Changes a profile.
 *
 * @extends ProfileCommand<ProfileResource>
 */
final readonly class UpdateProfileCommand extends ProfileCommand
{
    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        public UpdateProfileData $data,
    ) {}
}
