<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\ProjectAccessSetting;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentProjectGrant;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent in a project: its name and the line under it, a change waiting for its session or how it holds the
 * project.
 */
#[TypeScript]
final class ProjectAgentRow extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $line,
        public readonly ProjectAccessSetting $access,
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
            ProjectAccessSetting::from($access->value),
        );
    }

    /**
     * An agent that works elsewhere or nowhere, with the access its grant in the shown project holds, off for none.
     */
    public static function outsideProject(Agent $agent, AgentProjectGrant|null $grant): self
    {
        $access = ProjectAccessSetting::ofGrant($grant);

        return new self($agent->id, $agent->name, $grant?->access->label() ?? 'Off', $access);
    }
}
