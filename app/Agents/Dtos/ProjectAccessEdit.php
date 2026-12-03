<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use App\Agents\Enums\ProjectAccess;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Models\AgentProjectGrant;
use App\Projects\Dtos\ProjectWorkspace;
use Spatie\LaravelData\Dto;

/**
 * The owner's choice for one project of an agent: the setting, and the workspace it works in there unless it is off.
 */
final class ProjectAccessEdit extends Dto
{
    private function __construct(
        public readonly string $projectId,
        public readonly ProjectAccessSetting $setting,
        public readonly ProjectWorkspace|null $workspace,
    ) {}

    public static function grant(ProjectWorkspace $workspace, ProjectAccess $access): self
    {
        return new self($workspace->projectId, ProjectAccessSetting::ofAccess($access), $workspace);
    }

    public static function remove(string $projectId): self
    {
        return new self($projectId, ProjectAccessSetting::Off, null);
    }

    public function isRemoval(): bool
    {
        return $this->setting->isOff();
    }

    /**
     * Whether the agent's grant in the project already is what this edit asks for.
     */
    public function matches(AgentProjectGrant|null $grant): bool
    {
        return $this->setting === ProjectAccessSetting::ofGrant($grant) && $this->workspace == $grant?->workspace;
    }

    /**
     * Whether the edit takes away something the grant allows: less access, or another workspace than the one a
     * running session holds.
     */
    public function reduces(AgentProjectGrant|null $grant): bool
    {
        if ($grant === null) {
            return false;
        }

        if ($this->setting->isBelow(ProjectAccessSetting::ofGrant($grant))) {
            return true;
        }

        return $this->workspace != $grant->workspace;
    }

    public function equals(self $other): bool
    {
        return $this->projectId === $other->projectId
            && $this->setting === $other->setting
            && $this->workspace == $other->workspace;
    }
}
