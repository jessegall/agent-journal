<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Agents\ContainerManifest;
use App\Files\Contracts\WorkspaceSource;
use App\Files\ManifestMount;
use App\Files\Values\RelativeWorkspacePath;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

/**
 * A workspace the operator keeps as a server folder under /srv/journal/workspaces, bound in place after a helper
 * run checks it.
 */
final class FolderWorkspace extends Data implements WorkspaceSource
{
    public const string ROOT = '/srv/journal/workspaces';

    public function __construct(
        public readonly string $folder,
        // Whether the folder holds a Git repository with a commit, as the operator states, such as a clone.
        #[MapInputName('git_repository')]
        public readonly bool $isGitRepository = false,
    ) {}

    public function mount(bool $isWritable): ManifestMount
    {
        return ManifestMount::daemonBind($this->root(), ContainerManifest::WORKDIR, $isWritable);
    }

    /**
     * The folder as a host subpath of the workspace's own server folder.
     */
    public function mountAt(RelativeWorkspacePath $folder, bool $isWritable): ManifestMount
    {
        return ManifestMount::daemonBind($folder->under($this->root()), ContainerManifest::WORKDIR, $isWritable);
    }

    public function preparations(HelperContainerRunner $runs): array
    {
        return [$runs->directMountPreparation($this->root())];
    }

    /**
     * A folder offers a worktree when the operator states it holds a Git repository with a commit.
     */
    public function offersWorktree(): bool
    {
        return $this->isGitRepository;
    }

    private function root(): string
    {
        return self::ROOT.'/'.$this->folder;
    }
}
