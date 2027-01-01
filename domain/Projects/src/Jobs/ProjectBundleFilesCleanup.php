<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\QueryLimit;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Support\BundleFiles;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Deletes the files of each branch transfer nobody still has to read, and everything of a project that is deleted.
 */
#[RunEvery(10)]
#[Queue('long'), Connection('long')]
final class ProjectBundleFilesCleanup implements BusMessage, ShouldQueue
{
    /**
     * Reads the folders before the records, so a transfer made meanwhile is not seen.
     */
    public function handle(BundleFiles $files): void
    {
        foreach (array_chunk($files->projectIds(), QueryLimit::RECORD_LIMIT) as $projectIds) {
            $bundleIds = array_combine($projectIds, array_map($files->bundleIds(...), $projectIds));
            $present = Project::query()->whereKey($projectIds)->pluck('id')->all();

            foreach (array_diff($projectIds, $present) as $projectId) {
                $files->forgetProject($projectId);
            }

            foreach ($present as $projectId) {
                $this->forgetReadBundles($files, $projectId, $bundleIds[$projectId]);
            }
        }
    }

    /**
     * Deletes the files of those of the bundles nobody still has to read.
     *
     * @param  BundleFiles  $files
     * @param  string  $projectId
     * @param  list<string>  $bundleIds
     */
    private function forgetReadBundles(BundleFiles $files, string $projectId, array $bundleIds): void
    {
        foreach (array_chunk($bundleIds, QueryLimit::RECORD_LIMIT) as $ids) {
            $project = Project::query()->whereKey($projectId);
            $unread = ProjectBundle::queryUnder($project)->whereKey($ids)->withFilesToRead()->pluck('id')->all();

            foreach (array_diff($ids, $unread) as $bundleId) {
                $files->forget($projectId, $bundleId);
            }
        }
    }
}
