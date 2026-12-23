<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoticeProcessLine;

use App\Engine\Bus\Command;
use App\Engine\Shell\Data\QueuedAgentData;
use App\Engine\Shell\Data\RunningProcessData;

/**
 * Raises, for the main agent of each chat, that several of its agents wait in line for a place to run a process.
 *
 * @extends Command<null>
 */
final readonly class NoticeProcessLineCommand extends Command
{
    /**
     * @param  list<QueuedAgentData>  $waiting
     * @param  list<RunningProcessData>  $running
     */
    public function __construct(public array $waiting, public array $running) {}
}
