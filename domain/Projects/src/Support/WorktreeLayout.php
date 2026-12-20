<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;

/**
 * Where a writer's worktree and the repository it shares stand in every container that sees them, so the paths Git
 * keeps at both ends stay true.
 */
final readonly class WorktreeLayout
{
    /**
     * Where the repository a worktree shares is seen.
     */
    public const string COMMON_FOLDER = '/projects/common/.git';

    /**
     * The folder each worktree stands in, by the id of its storage.
     */
    public const string WORKTREES_FOLDER = '/projects/worktrees';

    /**
     * Where the worktree of the storage stands.
     */
    public static function folderOf(string $storageId): string
    {
        return self::WORKTREES_FOLDER."/{$storageId}";
    }

    /**
     * The branch of the worktree of the storage, named by the project's number and the storage.
     */
    public static function branchOf(int $projectNumber, string $storageId): string
    {
        return "journal/{$projectNumber}/{$storageId}";
    }

    /**
     * The text the worktree of the storage is locked with, so no prune removes it.
     */
    public static function lockReasonOf(string $storageId): string
    {
        return "journal-worktree/{$storageId}";
    }

    /**
     * The worktree's volume and the repository of its source, each mounted where the worktree's Git expects it. Docker looks
     * the .git folder up itself, as agents can put a link in its place.
     *
     * @param  MountSource  $source  the volume or folder of the project's files
     * @param  string  $volume  the volume the worktree lies in
     * @param  string  $storageId
     * @param  bool  $isReadOnly
     * @return list<Mount>
     */
    public static function mountsOf(MountSource $source, string $volume, string $storageId, bool $isReadOnly): array
    {
        $worktree = Mount::at($volume, self::folderOf($storageId), $isReadOnly);
        $repository = $source->folder('.git')->mountAt(self::COMMON_FOLDER, $isReadOnly);

        return [$worktree, $repository];
    }
}
