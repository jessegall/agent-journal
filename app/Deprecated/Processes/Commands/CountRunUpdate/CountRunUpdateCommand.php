<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\CountRunUpdate;

use App\Deprecated\Processes\ProcessCommand;

/**
 * A committed chunk counts one more update of its segment, so the pages that show the run get a live update; only the
 * capture of a chunk runs it, at most once a second, inside its transaction.
 *
 * @extends ProcessCommand<null>
 *
 * @deprecated
 */
final readonly class CountRunUpdateCommand extends ProcessCommand
{
    public function __construct(public string $runId, public string $segmentId) {}
}
