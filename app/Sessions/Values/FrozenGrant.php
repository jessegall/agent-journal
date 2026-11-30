<?php

declare(strict_types=1);

namespace App\Sessions\Values;

use App\Agents\Enums\ProjectAccess;
use Spatie\LaravelData\Data;

/**
 * One project a start may reach, frozen with the start: its workspace, whether it may write there, and the folder it
 * is mounted at in the container, named by the project's id, which never changes.
 */
final class FrozenGrant extends Data
{
    public const string PROJECTS_FOLDER = '/projects';

    public function __construct(
        public readonly FrozenWorkspace $workspace,
        public readonly ProjectAccess $access,
    ) {}

    public function containerFolder(): string
    {
        return self::PROJECTS_FOLDER.'/'.$this->workspace->projectId;
    }
}
