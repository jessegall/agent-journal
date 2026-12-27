<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Models\ProjectBundle;
use Override;

/**
 * Selects the bundle records that belong to a project.
 *
 * @extends ResourceFilters<ProjectBundle>
 */
final readonly class ProjectBundleFilters extends ResourceFilters
{
    /**
     * The latest transfers first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->latest('id'));
    }

    /**
     * Keeps the bundles of the given project.
     */
    public static function forProject(string $projectId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->where('project_id', $projectId));
    }

    /**
     * Limits the bundles to verified snapshots from one run.
     */
    public function readySnapshotsOf(string $runId): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query
            ->where('source_run_id', $runId)->where('source', BundleSource::Snapshot)->where('status', BundleStatus::Ready));
    }

    /**
     * Limits the bundles to those opened at this time or later.
     */
    public function openedSince(string $time): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->where('created_at', '>=', $time));
    }

    /**
     * Limits the bundles to this verified Git commit, excluding working snapshots.
     */
    public function withStoredCommit(string $commit): self
    {
        return $this->whereBounded(static fn (ModelQuery $query): ModelQuery => $query
            ->where('commit', $commit)->whereIn('status', [BundleStatus::Ready, BundleStatus::Published])
            ->whereNotIn('source', [BundleSource::Snapshot, BundleSource::SnapshotDepot]));
    }
}
