<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Files\Contracts\WorkspaceSource;
use App\Hosts\Exceptions\WorkspaceSourceMissing;
use App\Models\Projects\ProjectBinding;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Values\ProjectWorkspace;

/**
 * The source an agent's chosen workspace comes from: the installation's configured source for its own environment,
 * or the folder a binding registered on its own host.
 */
final readonly class ProjectWorkspaceSources
{
    public function __construct(private ArrangementSetting $arrangement) {}

    /**
     * @throws WorkspaceSourceMissing
     */
    public function sourceOf(ProjectWorkspace $workspace): WorkspaceSource
    {
        return match ($workspace->sourceType) {
            ProjectSourceType::Installation => $this->arrangement->installationSource(),
            ProjectSourceType::Binding => LinkedFolderWorkspace::of(
                ProjectBinding::findServingInstall($workspace->sourceId)
                    ?? throw WorkspaceSourceMissing::forLinkedFolder($workspace->sourceId),
            ),
            ProjectSourceType::Import => throw WorkspaceSourceMissing::forImport(),
        };
    }
}
