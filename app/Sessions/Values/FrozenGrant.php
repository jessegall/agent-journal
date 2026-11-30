<?php

declare(strict_types=1);

namespace App\Sessions\Values;

use App\Agents\Enums\ProjectAccess;
use Spatie\LaravelData\Data;

/**
 * One project a start may reach, frozen with the start: its workspace, whether it may write there, and the name of
 * the folder it is mounted at in the container, which the project keeps for good.
 */
final class FrozenGrant extends Data
{
    public const string PROJECTS_FOLDER = '/projects';

    public function __construct(
        public readonly FrozenWorkspace $workspace,
        public readonly ProjectAccess $access,
        public readonly string $folderName,
    ) {}

    /**
     * The folder a project of this folder name is mounted at in a container.
     */
    public static function mountedAt(string $folderName): string
    {
        return self::PROJECTS_FOLDER.'/'.$folderName;
    }

    public function containerFolder(): string
    {
        return self::mountedAt($this->folderName);
    }
}
