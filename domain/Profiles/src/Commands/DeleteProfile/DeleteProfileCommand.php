<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DeleteProfile;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Profiles\Commands\ProfileCommand;
use Domain\Profiles\Models\Profile;

/**
 * Deletes a profile.
 *
 * @extends ProfileCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Profile::class, Authorize::Delete)]
final readonly class DeleteProfileCommand extends ProfileCommand
{
    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
    ) {}
}
