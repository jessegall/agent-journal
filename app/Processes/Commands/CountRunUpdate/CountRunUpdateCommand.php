<?php

declare(strict_types=1);

namespace App\Processes\Commands\CountRunUpdate;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * A committed chunk counts one more update of its segment, so the pages that show the run get a live update; only the
 * capture of a chunk runs it, at most once a second, inside its transaction.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(CountRunUpdateHandler::class)]
final readonly class CountRunUpdateCommand extends ProcessCommand
{
    public function __construct(public string $runId, public string $segmentId) {}
}
