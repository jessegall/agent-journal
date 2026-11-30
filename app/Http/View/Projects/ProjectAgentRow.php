<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Agents\Enums\ProjectAccess;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent beside a project: its name, the line under it (a change waiting for its session, else its project), the
 * project revision a change of its access must have seen, and where that change is sent.
 */
#[TypeScript]
final class ProjectAgentRow extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly int $projectRevision,
        public readonly string $accessUrl,
    ) {}

    /**
     * An agent that works in the project shown, whose line says how it holds the project: Read only or Writes.
     */
    public static function inProject(Agent $agent, AgentProjectChange|null $change, ProjectAccess $access): self
    {
        return new self(
            $agent->id,
            $agent->name,
            $change?->waitingLine() ?? $access->label(),
            $agent->project_revision,
            route('agents.project.access', ['agent' => $agent->id], false),
        );
    }

    public static function fromAgent(Agent $agent, AgentProjectChange|null $change): self
    {
        return new self(
            $agent->id,
            $agent->name,
            $change?->waitingLine() ?? $agent->project?->label ?? 'No project',
            $agent->project_revision,
            route('agents.project.access', ['agent' => $agent->id], false),
        );
    }
}
