<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\InstallBuiltInProfiles;

use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\ProfileCommand;

/**
 * The journal activates its built-in profiles, with the project's proposal, the first time a start needs one.
 *
 * @extends ProfileCommand<ProfileActivation>
 *
 * @deprecated
 */
final readonly class InstallBuiltInProfilesCommand extends ProfileCommand
{
}
