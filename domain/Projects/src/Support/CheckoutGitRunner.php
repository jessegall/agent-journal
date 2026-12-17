<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\Mount;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Exceptions\ProjectRefused;

/**
 * Reads where a folder of the agents' Docker starts, or makes a separate copy of it in a volume, in a short-lived container.
 */
final readonly class CheckoutGitRunner
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-checkout';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/checkout/Dockerfile';

    /**
     * The source folder.
     */
    private const string SOURCE_FOLDER = '/source';

    /**
     * The copy folder.
     */
    private const string COPY_FOLDER = '/copy';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 900;

    /**
     * The exit no git.
     */
    private const int EXIT_NO_GIT = 3;

    /**
     * The exit no commit.
     */
    private const int EXIT_NO_COMMIT = 4;

    /**
     * The changed.
     */
    private const string CHANGED = 'changed ';

    public function __construct(private ShortLivedContainerRunner $containers) {}

    /**
     * The commit and branch the folder or volume holds now.
     */
    public function read(string $source): CheckoutStart
    {
        $result = $this->run('read', $source, [], []);

        return self::reportOf($result);
    }

    /**
     * Makes the copy of the source in the volume, on a branch named from the given name, and gives where it starts.
     *
     * @param  string  $source
     * @param  string  $volume
     * @param  string  $branch
     * @return CheckoutStart
     *
     * @throws ProjectRefused when the source has no Git repository or no commit
     */
    public function copy(string $source, string $volume, string $branch): CheckoutStart
    {
        $result = $this->run('copy', $source, [Mount::writable($volume, self::COPY_FOLDER)], ['BRANCH' => $branch]);

        return self::reportOf($result);
    }

    /**
     * Adds the worktree of the source's repository in the empty volume, on the branch at the base commit, and gives where
     * it starts; one added before is only checked.
     *
     * @param  string  $source
     * @param  string  $volume
     * @param  string  $storageId
     * @param  string  $branch
     * @param  string  $base
     * @return CheckoutStart
     *
     * @throws ProjectRefused when the base commit is not in the repository or the worktree is not the one asked for
     */
    public function addWorktree(
        string $source,
        string $volume,
        string $storageId,
        string $branch,
        string $base,
    ): CheckoutStart {
        $result = $this->runInWorktree('worktree', $source, $volume, $storageId, [
            'BRANCH' => $branch,
            'BASE' => $base,
        ]);

        return self::reportOf($result);
    }

    /**
     * Where the worktree in the volume stands now, refused unless it is still the locked worktree of the source on the
     * branch.
     */
    public function readWorktree(string $source, string $volume, string $storageId, string $branch): CheckoutStart
    {
        $result = $this->runInWorktree('verify', $source, $volume, $storageId, ['BRANCH' => $branch]);

        return self::reportOf($result);
    }

    /**
     * The files of the folder or volume that changed since its last commit, new ones included, by their paths in it.
     *
     * @param  string  $source
     * @return list<string>
     */
    public function changedFiles(string $source): array
    {
        $result = $this->run('status', $source, [], []);

        return self::changesOf($result);
    }

    /**
     * What would be lost with the folder or volume: its changed, new and ignored files, other branches, stash and commits
     * only the reflog still lists.
     */
    public function contentsOf(string $source): StorageContentsData
    {
        $result = $this->run('contents', $source, [], []);

        return self::contentsReportOf($result);
    }

    /**
     * The contents the script printed; a refusal when Git failed.
     */
    private static function contentsReportOf(ContainerResult $result): StorageContentsData
    {
        if (! $result->hasExitedWith(0)) {
            throw ProjectRefused::changesUnread();
        }

        return StorageContentsData::fromPrinted($result->output);
    }

    /**
     * How the script ended in the mode, with the source mounted read only beside the other mounts.
     *
     * @param  string  $mode
     * @param  string  $source
     * @param  list<Mount>  $mounts
     * @param  array<string, string>  $environment
     * @return ContainerResult
     */
    private function run(string $mode, string $source, array $mounts, array $environment): ContainerResult
    {
        return $this->containers->result(self::IMAGE, self::DOCKERFILE, [
            'MODE' => $mode,
            ...$environment,
        ], [
            Mount::readOnly($source, self::SOURCE_FOLDER),
            ...$mounts,
        ], self::SECONDS_LIMIT);
    }

    /**
     * How the script ended in the mode, with the worktree and its repository mounted where the worktree's Git expects
     * them.
     *
     * @param  string  $mode
     * @param  string  $source
     * @param  string  $volume
     * @param  string  $storageId
     * @param  array<string, string>  $environment
     * @return ContainerResult
     */
    private function runInWorktree(
        string $mode,
        string $source,
        string $volume,
        string $storageId,
        array $environment,
    ): ContainerResult {
        $mounts = WorktreeLayout::mountsOf($source, $volume, $storageId, false);

        return $this->containers->result(self::IMAGE, self::DOCKERFILE, [
            'MODE' => $mode,
            'SOURCE' => WorktreeLayout::folderOf($storageId),
            'LOCK_REASON' => WorktreeLayout::lockReasonOf($storageId),
            ...$environment,
        ], $mounts, self::SECONDS_LIMIT);
    }

    /**
     * The changed files the script printed, one per line; a refusal when Git failed.
     *
     * @param  ContainerResult  $result
     * @return list<string>
     */
    private static function changesOf(ContainerResult $result): array
    {
        if (! $result->hasExitedWith(0)) {
            throw ProjectRefused::changesUnread();
        }

        $lines = explode("\n", $result->output);
        $changed = array_filter($lines, static fn (string $line): bool => str_starts_with($line, self::CHANGED));

        $files = array_map(static fn (string $line): string => substr($line, strlen(self::CHANGED)), $changed);

        return array_values($files);
    }

    /**
     * Where the folder starts, as the script printed it; a refusal when it has no Git, no commit, or Git failed.
     */
    private static function reportOf(ContainerResult $result): CheckoutStart
    {
        return match (true) {
            $result->hasExitedWith(0) => CheckoutStart::fromReport($result->output),
            $result->hasExitedWith(self::EXIT_NO_GIT) => throw ProjectRefused::noGit(),
            $result->hasExitedWith(self::EXIT_NO_COMMIT) => throw ProjectRefused::emptyRepository(),
            default => throw ProjectRefused::checkoutNotPrepared(),
        };
    }
}
