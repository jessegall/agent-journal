<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Agents\ContainerManifest;
use App\Files\Contracts\WorkspaceSource;
use App\Files\ManifestMount;
use App\Files\Values\RelativeWorkspacePath;
use App\Models\Projects\ProjectImport;

/**
 * A project the journal cloned from Git into a volume of its own: the published project/ folder of the volume, by its
 * subpath, worked in directly or in an agent's worktree under project/.journal/worktrees. The import helper made and
 * checked it, so no run prepares it again.
 */
final readonly class ImportVolumeWorkspace implements WorkspaceSource
{
    /**
     * The folder of the volume the import publishes the project in.
     */
    public const string PROJECT_FOLDER = 'project';

    private function __construct(private string $volume) {}

    public static function of(ProjectImport $import): self
    {
        return new self($import->volume);
    }

    public function mount(bool $isWritable): ManifestMount
    {
        return ManifestMount::volumeFolder(
            $this->volume,
            RelativeWorkspacePath::ofRegistration(self::PROJECT_FOLDER),
            ContainerManifest::WORKDIR,
            $isWritable,
        );
    }

    /**
     * The folder inside the published project, as a subpath of the volume.
     */
    public function mountAt(RelativeWorkspacePath $folder, bool $isWritable): ManifestMount
    {
        return ManifestMount::volumeFolder(
            $this->volume,
            RelativeWorkspacePath::ofRegistration(self::PROJECT_FOLDER.'/'.$folder->path),
            ContainerManifest::WORKDIR,
            $isWritable,
        );
    }

    public function preparations(HelperContainerRunner $runs): array
    {
        return [];
    }

    /**
     * A published import is a clone with a commit, which the helper checked before it was published.
     */
    public function offersWorktree(): bool
    {
        return true;
    }
}
