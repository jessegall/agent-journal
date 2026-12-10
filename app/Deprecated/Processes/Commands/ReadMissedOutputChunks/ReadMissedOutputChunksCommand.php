<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReadMissedOutputChunks;

use App\Deprecated\Processes\ProcessCommand;

/**
 * The journal reads on every recently written segment whose live reader may have missed a chunk, the last one too.
 *
 * @extends ProcessCommand<int>
 *
 * @deprecated
 */
final readonly class ReadMissedOutputChunksCommand extends ProcessCommand
{
}
