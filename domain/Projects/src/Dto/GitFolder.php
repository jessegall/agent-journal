<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * @param  string  $readMode  the script's mode that reads where the folder stands, a worktree's checking it too
     * @param  string  $source  where the script sees the folder
     * @param  Option<string>  $branch  the branch of a worktree
     * @param  Option<string>  $lockReason  why a worktree is locked
     * @param  Option<string>  $keptVolume  the volume of a repository the journal keeps itself
     */
    private function __construct(
        public readonly array $mounts,
        public readonly string $readMode,
        public readonly string $source,
        public readonly Option $branch = new None(),
        public readonly Option $lockReason = new None(),
        public readonly Option $keptVolume = new None(),
    ) {}

    /**
     * A folder or volume that holds its own Git, seen read-only.
     */
    public static function plain(MountSource $source): self
    {
        return new self([$source->readOnlyAt(self::PLAIN_FOLDER)], 'read', self::PLAIN_FOLDER);
    }

    /**
     * A repository in a volume the journal keeps the project's files in, seen read-only.
     */
    public static function keptIn(string $volume): self
    {
        return clone (self::plain(MountSource::of($volume)), ['keptVolume' => new Some($volume)]);
    }

    /**
     * A writer's worktree in its volume and the repository of the project's files, seen read-only where the worktree's
     * Git expects them.
     */
    public static function worktree(MountSource $common, string $volume, string $storageId, string $branch): self
    {
        $mounts = WorktreeLayout::mountsOf($common, $volume, $storageId, true);

        $folder = WorktreeLayout::folderOf($storageId);
        $lockReason = WorktreeLayout::lockReasonOf($storageId);

        return new self($mounts, 'verify', $folder, new Some($branch), new Some($lockReason));
    }

    /**
     * The values the checkout script reads the folder by: where it sees it and, for a worktree, its branch and why it is
     * locked.
     */
    public function environment(): EnvironmentVariableBag
    {
        $environment = new EnvironmentVariableBag()->with('SOURCE', $this->source);

        foreach ($this->branch as $branch) {
            $environment = $environment->with('BRANCH', $branch);
        }

        foreach ($this->lockReason as $lockReason) {
            $environment = $environment->with('LOCK_REASON', $lockReason);
        }

        return $environment;
    }

    /**
     * The same folder with every mount writable, for adding or removing a worktree.
     */
    public function writable(): self
    {
        return clone ($this, ['mounts' => array_map(self::writableMountOf(...), $this->mounts)]);
    }

    /**
     * The mount in the same place, now writable.
     */
    private static function writableMountOf(Mount $mount): Mount
    {
        return $mount->seenAt($mount->target, false);
    }
}
