<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\Mount;
use Domain\Projects\Support\WorktreeLayout;

/**
 * Where the checkout script finds a project folder with its Git: a plain folder or volume, or a writer's worktree beside
 * the repository it shares, with the values the script reads it by.
 */
final class GitFolder extends JournalDto
{
    /**
     * Where a plain folder is seen.
     */
    private const string PLAIN_FOLDER = '/source';

    /**
     * @param  list<Mount>  $mounts
     * @param  array<string, string>  $environment
     * @param  string  $readMode  the script's mode that reads where the folder stands, a worktree's checking it too
     */
    private function __construct(
        public readonly array $mounts,
        public readonly array $environment,
        public readonly string $readMode,
    ) {}

    /**
     * A folder or volume that holds its own Git, seen read-only.
     */
    public static function plain(string $source): self
    {
        return new self([Mount::readOnly($source, self::PLAIN_FOLDER)], ['SOURCE' => self::PLAIN_FOLDER], 'read');
    }

    /**
     * A writer's worktree in its volume and the repository of the project's files, seen read-only where the worktree's
     * Git expects them.
     */
    public static function worktree(string $common, string $volume, string $storageId, string $branch): self
    {
        $mounts = WorktreeLayout::mountsOf($common, $volume, $storageId, true);

        return new self($mounts, [
            'SOURCE' => WorktreeLayout::folderOf($storageId),
            'BRANCH' => $branch,
            'LOCK_REASON' => WorktreeLayout::lockReasonOf($storageId),
        ], 'verify');
    }

    /**
     * The same folder with every mount writable, for adding or removing a worktree.
     */
    public function writable(): self
    {
        return clone ($this, ['mounts' => array_map(self::writableMountOf(...), $this->mounts)]);
    }

    /**
     * The mount, writable.
     */
    private static function writableMountOf(Mount $mount): Mount
    {
        return new Mount($mount->target, false, $mount->type, $mount->subpath, $mount->source);
    }
}
