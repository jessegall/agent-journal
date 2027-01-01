<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteBriefPause;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Notes that the work on a record was paused or goes on, which holds for the briefs about it.
 *
 * @extends AgentCommand<null>
 */
final readonly class NoteBriefPauseCommand extends AgentCommand
{
    public function __construct(public RecordReference $record) {}
}
