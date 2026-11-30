<?php

declare(strict_types=1);

namespace App\Agents\Values;

use App\Agents\Enums\ProjectAccessSetting;
use App\Models\Agents\AgentProjectGrant;
use App\Projects\Values\ProjectWorkspace;
use InvalidArgumentException;

/**
 * The owner's choice for one project of an agent: the setting, and the workspace it works in there unless it is off.
 */
final readonly class ProjectAccessEdit
{
    private function __construct(
        public string $projectId,
        public ProjectAccessSetting $setting,
        public ProjectWorkspace|null $workspace,
    ) {}

    public static function grant(ProjectWorkspace $workspace, ProjectAccessSetting $setting): self
    {
        if ($setting->isOff()) {
            throw new InvalidArgumentException('A grant is read only or writable; off is a removal.');
        }

        return new self($workspace->projectId, $setting, $workspace);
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
