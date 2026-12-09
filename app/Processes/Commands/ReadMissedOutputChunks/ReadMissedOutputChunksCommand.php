<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadMissedOutputChunks;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * The journal reads on every recently written segment whose live reader may have missed a chunk, the last one too.
 *
 * @extends ProcessCommand<int>
 */
#[HandledBy(ReadMissedOutputChunksHandler::class)]
final readonly class ReadMissedOutputChunksCommand extends ProcessCommand {}
