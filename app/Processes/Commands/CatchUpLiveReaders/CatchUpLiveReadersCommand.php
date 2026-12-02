<?php

declare(strict_types=1);

namespace App\Processes\Commands\CatchUpLiveReaders;

use App\Attributes\Commands\Entry;
use App\Bus\Enums\CommandEntry;
use App\Support\Command;

/**
 * The journal reads on every recently written part whose live reader may have missed a chunk, the last one too.
 *
 * @extends Command<int>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class CatchUpLiveReadersCommand extends Command {}
