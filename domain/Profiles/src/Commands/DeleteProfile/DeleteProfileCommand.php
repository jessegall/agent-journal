<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DeleteProfile;

use App\Engine\Bus\Attributes\Target;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Models\Profile;

/**
 * Deletes a profile.
 *
 * @extends ProfileCommand<null>
 */
final readonly class DeleteProfileCommand extends ProfileCommand
{
    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
    ) {}
}
