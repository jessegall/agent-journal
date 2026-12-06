<?php

declare(strict_types=1);

namespace App\Records\Commands\InstallNumbers;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;
use App\Records\RecordCommand;

/**
 * Creates the journal's global number group, once; running it again changes nothing.
 *
 * @extends RecordCommand<null>
 */
#[CommandEntryAttribute(CommandEntry::HostControl)]
final readonly class InstallNumbersCommand extends RecordCommand {}
