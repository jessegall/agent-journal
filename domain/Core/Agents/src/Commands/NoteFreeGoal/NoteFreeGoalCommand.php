<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoteFreeGoal;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Notes that the work of a record became free for an agent to take.
 *
 * @extends AgentCommand<null>
 */
final readonly class NoteFreeGoalCommand extends AgentCommand
{
    public function __construct(public RecordReference $record) {}
}
