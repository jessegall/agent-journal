<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\InstallBuiltInProfiles;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Profiles\Data\ProfileActivation;
use Domain\Profiles\ProfileCommand;

/**
 * The journal activates its built-in profiles, with the project's proposal, the first time a start needs one.
 *
 * @extends ProfileCommand<ProfileActivation>
 */
#[HandledBy(InstallBuiltInProfilesHandler::class)]
#[CommandEntryAttribute(CommandEntry::HostControl, 'built-in profiles')]
final readonly class InstallBuiltInProfilesCommand extends ProfileCommand {}
