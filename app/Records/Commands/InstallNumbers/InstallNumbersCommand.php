<?php

declare(strict_types=1);

namespace App\Records\Commands\InstallNumbers;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * Creates the journal's global number group, once; running it again changes nothing.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::HostControl)]
final readonly class InstallNumbersCommand extends Command {}
