<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectLocationPageData;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectLocationRefused;
use App\Projects\Values\ProjectWorkspace;

/**
 * The projects of this journal that a browser may choose, and the places in them an agent may be started in.
 */
interface ProjectDirectory
{
    /**
     * Whether a project of this id exists to be chosen.
     */
    public function isListed(string $id): bool;

    /**
     * Every project, by label.
     *
     * @return list<ProjectData>
     */
    public function listed(): array;

    /**
     * One page of the start locations the acting actor may use, whose project, environment or machine holds the
     * search, in a stable order; the page's cursor reads the next one.
     */
    public function locations(string $search, string|null $cursor): ProjectLocationPageData;

    /**
     * One page of searchable start locations across the owner’s projects.
     */
    public function ownerLocations(string $search, string|null $cursor): ProjectLocationPageData;

    /**
     * The owner’s start locations for one project, with a cursor if there are more.
     */
    public function locationsOfProject(string $projectId): ProjectLocationPageData;

    /**
     * The folder an agent can use without choosing a project.
     */
    public function scratchFolderDescription(): string;

    /**
     * The workspace of the start location the starter named, its authorization checked again now; a location it may
     * not use is refused without a word about it.
     *
     * @throws ProjectLocationRefused
     */
    public function workspaceFor(
        string $sourceId,
        ProjectSourceType $sourceType,
        WorkspaceMode $mode,
    ): ProjectWorkspace;

    /**
     * Confirms the exact workspace is still available, independently of the viewer's project selection.
     *
     * @throws ProjectLocationRefused
     */
    public function assertUsable(ProjectWorkspace $workspace): void;

    /**
     * Resolves a start workspace for the owner independently of the browser's project selection.
     *
     * @throws ProjectLocationRefused
     */
    public function ownerWorkspaceFor(
        string $sourceId,
        ProjectSourceType $sourceType,
        WorkspaceMode $mode,
    ): ProjectWorkspace;
}
