<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\InstallInboxes;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * Installs the inboxes Core needs, once; a second run changes nothing.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::HostControl)]
final readonly class InstallInboxesCommand extends Command {}
