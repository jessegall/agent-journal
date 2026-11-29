<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Agents\ContainerManifest;
use App\Files\Contracts\WorkspaceSource;
use App\Files\ManifestMount;
use App\Files\Values\RelativeWorkspacePath;
use App\Models\Projects\ProjectBinding;

/**
 * The folder a connected machine linked, on its own host: its registered root, bound in place, or one folder inside
 * it. The relay checks the root itself, so no helper run prepares it.
 */
final readonly class LinkedFolderWorkspace implements WorkspaceSource
{
    private function __construct(private string $root) {}

    public static function of(ProjectBinding $binding): self
    {
        return new self($binding->canonical_root);
    }

    public function mount(bool $isWritable): ManifestMount
    {
        return ManifestMount::bind($this->root, ContainerManifest::WORKDIR, $isWritable);
    }

    /**
     * The folder as a host subpath of the registered root.
     */
    public function mountAt(RelativeWorkspacePath $folder, bool $isWritable): ManifestMount
    {
        return ManifestMount::bind($folder->under($this->root), ContainerManifest::WORKDIR, $isWritable);
    }

    public function preparations(HelperContainerRunner $runs): array
    {
        return [];
    }

    /**
     * A linked folder is not known to be a Git repository with a commit until its machine shows it.
     */
    public function offersWorktree(): bool
    {
        return false;
    }
}
