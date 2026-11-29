<?php

declare(strict_types=1);

namespace App\Files\Contracts;

use App\Files\ManifestMount;
use App\Files\Values\RelativeWorkspacePath;
use App\Hosts\HelperContainerRunner;
use App\Hosts\Protocol\Payloads\HostContainerRunPayload;

/**
 * Where a contained environment's workspace comes from, and the mount that puts it, or one folder inside it, at
 * /workspace.
 */
interface WorkspaceSource
{
    /**
     * How the workspace is mounted into an agent's container, writable or read only.
     */
    public function mount(bool $isWritable): ManifestMount;

    /**
     * How one folder inside the workspace is mounted at /workspace, as an agent's worktree is, writable or read only.
     */
    public function mountAt(RelativeWorkspacePath $folder, bool $isWritable): ManifestMount;

    /**
     * The helper runs that make it ready before a container mounts it.
     *
     * @return list<HostContainerRunPayload>
     */
    public function preparations(HelperContainerRunner $runs): array;

    /**
     * Whether an agent may work in a Git worktree of its own here: the source is known to be a Git repository with a
     * commit.
     */
    public function offersWorktree(): bool;
}
