<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\InstallBuiltInProfiles;

use App\Bus\Attributes\HandledBy;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\ProfileCommand;

/**
 * The journal activates its built-in profiles, with the project's proposal, the first time a start needs one.
 *
 * @extends ProfileCommand<ProfileActivation>
 */
#[HandledBy(InstallBuiltInProfilesHandler::class)]
final readonly class InstallBuiltInProfilesCommand extends ProfileCommand {}
