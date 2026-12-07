<?php

declare(strict_types=1);

namespace App\Agents\Commands\SetAgentProjects;

use App\Agents\AgentCommand;
use App\Agents\Data\AgentProjectSetData;
use App\Bus\Attributes\HandledBy;

/**
 * Gives the agent this set of projects, checking each folder it newly works in; answers whether anything changed.
 * Only starting an agent and the changes of its projects run it.
 *
 * @extends AgentCommand<bool>
 */
#[HandledBy(SetAgentProjectsHandler::class)]
final readonly class SetAgentProjectsCommand extends AgentCommand
{
    public function __construct(public string $agentId, public AgentProjectSetData $projects) {}
}
