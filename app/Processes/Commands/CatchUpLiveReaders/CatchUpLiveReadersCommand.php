<?php

declare(strict_types=1);

namespace App\Processes\Commands\CatchUpLiveReaders;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The journal reads on every recently written segment whose live reader may have missed a chunk, the last one too.
 *
 * @extends Command<int>
 */
#[CommandEntryAttribute(CommandEntry::HostControl)]
final readonly class CatchUpLiveReadersCommand extends Command {}
