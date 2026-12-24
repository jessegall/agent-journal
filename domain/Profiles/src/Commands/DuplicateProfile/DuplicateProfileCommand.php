<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DuplicateProfile;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Creates a copy of a profile, with the next profile number, to start another profile from.
 *
 * @extends ProfileCommand<ProfileResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class DuplicateProfileCommand extends ProfileCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
    ) {}
}
