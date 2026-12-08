<?php

declare(strict_types=1);

namespace App\Records\Commands\InstallNumbers;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Records\RecordCommand;

/**
 * Creates the journal's global number group, once; running it again changes nothing.
 *
 * @extends RecordCommand<null>
 */
#[HandledBy(InstallNumbersHandler::class)]
#[CommandEntryAttribute(CommandEntry::HostControl, 'number install')]
final readonly class InstallNumbersCommand extends RecordCommand {}
