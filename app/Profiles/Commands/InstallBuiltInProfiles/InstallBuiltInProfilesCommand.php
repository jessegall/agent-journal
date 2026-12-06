<?php

declare(strict_types=1);

namespace App\Profiles\Commands\InstallBuiltInProfiles;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;
use App\Profiles\Data\ProfileActivation;

/**
 * The journal activates its built-in profiles, with the project's proposal, the first time a start needs one.
 *
 * @extends Command<ProfileActivation>
 */
#[CommandEntryAttribute(CommandEntry::HostControl)]
final readonly class InstallBuiltInProfilesCommand extends Command {}
