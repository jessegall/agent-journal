<?php

declare(strict_types=1);

namespace App\Agents\Commands\KeepAgentProjects;

use App\Agents\AgentCommand;
use App\Agents\Data\AgentProjectSetData;
use App\Bus\Attributes\HandledBy;

/**
 * Gives an agent this set of projects as its project records and works it in them from its next start. Only setting
 * an agent's projects, failing its restart and removing a project run it, each after its own checks.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(KeepAgentProjectsHandler::class)]
final readonly class KeepAgentProjectsCommand extends AgentCommand
{
    public function __construct(public string $agentId, public AgentProjectSetData $projects) {}
}
