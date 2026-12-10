<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordRunningTool;

use App\Agents\AgentCommand;
use App\Agents\Dtos\RunningToolChange;
use App\Bus\Attributes\HandledBy;

/**
 * Changes the tool call the agent's activity line names: a call its hooks let run starts, the running one finishes,
 * or a new turn or context clears it. Only answering a hook runs it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(RecordRunningToolHandler::class)]
final readonly class RecordRunningToolCommand extends AgentCommand
{
    public function __construct(public string $agentId, public RunningToolChange $change) {}
}
