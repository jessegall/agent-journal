<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordWatchedProcessGroup;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * Notes the process group a watched run's command leads once it started. Only the watched process supervisor runs it.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(RecordWatchedProcessGroupHandler::class)]
final readonly class RecordWatchedProcessGroupCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public int $groupId) {}
}
