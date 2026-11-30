<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\UnassignAgentProject\UnassignAgentProjectCommand;
use App\Models\Agents\Agent;

final class UnassignAgentProjectRequest extends AgentProjectRequest
{
    public function command(Agent $agent): UnassignAgentProjectCommand
    {
        return new UnassignAgentProjectCommand($agent->id, $this->integer('seenRevision'), $this->seenChangeId());
    }
}
