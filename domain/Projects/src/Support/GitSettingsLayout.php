<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;

/**
 * Where the container of an agent sees Git settings of its own, in place of those of the repository it shares with others.
 * The checkout script lays them out in the repository itself (checkout/lib/git-settings.sh).
 */
final readonly class GitSettingsLayout
{
    /**
     * The folder in a repository that holds the settings, and where a container sees those of its own agent.
     */
    private const string FOLDER = 'journal';

    /**
     * What Git reads a program from, or where it looks for that; the containers see plain ones only the journal writes.
     */
    private const array SHARED_NAMES = ['commondir', 'config', 'config.worktree', 'hooks', 'info'];

    /**
     * The repository of a folder at the path, with the settings of the checkout.
     *
     * @param  MountSource  $folder
     * @param  string  $path
     * @param  string  $checkoutId
     * @param  bool  $isReadOnly
     * @return list<Mount>
     */
    public static function mountsInFolder(
        MountSource $folder,
        string $path,
        string $checkoutId,
        bool $isReadOnly,
    ): array {
        $repository = $folder->folder('.git');
        $target = "{$path}/.git";

        return [
            // As a mount of its own, the repository cannot be moved away and another one put in its place.
            $repository->mountAt($target, $isReadOnly),
            ...self::settingsIn($repository, $target, $checkoutId, $isReadOnly),
        ];
    }

    /**
     * The settings of the checkout for the worktree of the storage, in the repository it shares.
     *
     * @param  MountSource  $folder
     * @param  string  $storageId
     * @param  string  $checkoutId
     * @param  bool  $isReadOnly
     * @return list<Mount>
     */
    public static function mountsInWorktree(
        MountSource $folder,
        string $storageId,
        string $checkoutId,
        bool $isReadOnly,
    ): array {
        $repository = $folder->folder('.git');
        $target = WorktreeLayout::COMMON_FOLDER;

        return [
            self::sharedMountOf($repository, 'commondir-worktree', "{$target}/worktrees/{$storageId}/commondir"),
            ...self::settingsIn($repository, $target, $checkoutId, $isReadOnly),
        ];
    }

    /**
     * The settings of the checkout, and the plain ones over those of the repository.
     *
     * @param  MountSource  $repository
     * @param  string  $target
     * @param  string  $checkoutId
     * @param  bool  $isReadOnly
     * @return list<Mount>
     */
    private static function settingsIn(
        MountSource $repository,
        string $target,
        string $checkoutId,
        bool $isReadOnly,
    ): array {
        $folder = $target.'/'.self::FOLDER;
        $settings = $repository->folder(self::FOLDER."/agents/{$checkoutId}");
        $mounts = [$settings->mountAt($folder, $isReadOnly)];

        foreach (self::SHARED_NAMES as $name) {
            $mounts[] = self::sharedMountOf($repository, $name, "{$target}/{$name}");
        }

        // Git refuses to clone linked objects, and a worktree an agent makes finds its settings two folders up.
        foreach (['objects', 'worktrees'] as $name) {
            $mounts[] = $repository->folder($name)->mountAt("{$folder}/{$name}", $isReadOnly);
        }

        return $mounts;
    }

    /**
     * What the journal wrote for every container, seen read only at the path.
     */
    private static function sharedMountOf(MountSource $repository, string $name, string $target): Mount
    {
        return $repository->folder(self::FOLDER."/shared/{$name}")->readOnlyAt($target);
    }
}
