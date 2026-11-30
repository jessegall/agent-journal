<?php

declare(strict_types=1);

namespace App\Agents\Values;

use App\Sessions\Values\FrozenGrant;

/**
 * The project an agent works in after a switch, the folder its commands run in there and the revision it is at.
 */
final readonly class ProjectSwitched
{
    public function __construct(public string $projectId, public string $folder, public int $revision) {}

    public static function of(string $projectId, int $revision): self
    {
        return new self($projectId, FrozenGrant::PROJECTS_FOLDER."/{$projectId}", $revision);
    }
}
