<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Options\Some;
use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\FinishBundleUpload\FinishBundleUploadCommand;
use Domain\Projects\Commands\OpenProjectBundle\OpenProjectBundleCommand;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Dto\PackedPrivateFiles;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Projects\Jobs\ProjectBundleFilesCleanup;
use Domain\Projects\ProjectBundleFilters;
use Domain\Projects\Resources\ProjectBundleResource;
use Domain\Projects\Support\BundleFiles;
use Domain\Projects\Tests\Support\SeedsBundles;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectBundleFilesCleanup::class)]
final class ProjectBundleFilesCleanupTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsBundles;

    public function test_it_removes_missing_bundle_folders_and_keeps_a_ready_bundle(): void
    {
        $bundle = $this->branchBundle(BundleSource::Machine);
        $this->receiveBundle($bundle, 'available');
        $files = $this->domain(BundleFiles::class);
        $readyFolder = $files->openFolder($bundle->projectId, $bundle->id);
        $missingId = (string) Str::ulid();
        $missingFolder = $files->openFolder($bundle->projectId, $missingId);
        File::put("{$missingFolder}/history.bundle", 'orphaned');

        $queries = $this->queriesOn(
            'project_bundles',
            fn () => $this->app->call(new ProjectBundleFilesCleanup()->handle(...)),
        );

        $this->assertCount(1, $queries);
        $this->assertDirectoryExists($readyFolder);
        $this->assertDirectoryDoesNotExist($missingFolder);
    }

    public function test_it_keeps_snapshot_upload_files_while_the_snapshot_is_waiting(): void
    {
        $bundle = $this->branchBundle(BundleSource::Snapshot);
        $files = $this->isolateBundles();
        $folder = $files->openFolder($bundle->projectId, $bundle->id);
        File::put("{$folder}/part-0", 'still uploading');

        $this->app->call(new ProjectBundleFilesCleanup()->handle(...));

        $this->assertFileExists("{$folder}/part-0");
    }

    public function test_it_removes_a_refused_bundle_folder(): void
    {
        $bundle = $this->branchBundle(BundleSource::Machine);
        $files = $this->isolateBundles();
        $folder = $files->openFolder($bundle->projectId, $bundle->id);
        File::put("{$folder}/part-0", 'refused');
        $this->dispatch(new FinishBundleUploadCommand(
            $bundle->projectId,
            $bundle->id,
            $bundle->sourceRunId,
            isRefused: true,
        ));

        $this->app->call(new ProjectBundleFilesCleanup()->handle(...));

        $this->assertDirectoryDoesNotExist($folder);
    }

    public function test_it_removes_the_project_folder_after_the_project_is_deleted(): void
    {
        $bundle = $this->branchBundle(BundleSource::Machine);
        $files = $this->isolateBundles();
        $projectFolder = dirname($files->openFolder($bundle->projectId, $bundle->id));
        File::ensureDirectoryExists("{$projectFolder}/store.git");
        File::put("{$projectFolder}/store.git/objects", 'store');

        $this->dispatch(new DeleteProjectCommand($bundle->projectId, DeleteProjectData::new()));
        $this->app->call(new ProjectBundleFilesCleanup()->handle(...));

        $this->assertDirectoryDoesNotExist($projectFolder);
    }

    public function test_only_the_private_files_of_the_newest_snapshot_and_of_one_that_moves_stay(): void
    {
        $original = $this->branchBundle(BundleSource::Machine);
        $files = $this->isolateBundles();
        $this->dispatch(new ChangeProjectCopyCommand(
            $original->projectId,
            ChangeProjectCopyData::validateAndCreate(['alsoSend' => ['.env']]),
        ));

        $first = $this->snapshotOf($original);
        $firstExtras = $this->extrasOf($first);
        $this->recordReady($first, $files, 'snapshot one');
        $this->recordReady($firstExtras, $files, ".env\t".base64_encode('one')."\n", true);
        $firstExtrasFolder = $files->openFolder($first->projectId, $firstExtras->id);

        $second = $this->snapshotOf($original);
        $secondExtras = $this->extrasOf($second);
        $this->recordReady($second, $files, 'snapshot two');
        $this->recordReady($secondExtras, $files, ".env\t".base64_encode('two')."\n", true);
        $secondExtrasFolder = $files->openFolder($second->projectId, $secondExtras->id);

        $this->app->call(new ProjectBundleFilesCleanup()->handle(...));

        $this->assertDirectoryDoesNotExist($firstExtrasFolder);
        $this->assertDirectoryExists($secondExtrasFolder);

        Queue::fake([PackProjectBundle::class]);
        $depot = $this->dispatch(new OpenProjectBundleCommand(
            $original->projectId,
            OpenProjectBundleData::new(
                $original->sourceRunId,
                $original->readerRunId,
                'journal/agent',
                BundleSource::SnapshotDepot,
                self::COMMIT,
            ),
        ));

        $this->assertSame($secondExtras->id, $depot->extrasBundleId->get());

        $third = $this->snapshotOf($original);
        $this->recordReady($third, $files, 'snapshot three');

        $this->app->call(new ProjectBundleFilesCleanup()->handle(...));

        $this->assertDirectoryExists($secondExtrasFolder);
    }

    /**
     * Opens another snapshot from the same source run.
     */
    private function snapshotOf(ProjectBundleResource $original): ProjectBundleResource
    {
        return $this->dispatch(new OpenProjectBundleCommand(
            $original->projectId,
            OpenProjectBundleData::new(
                $original->sourceRunId,
                $original->readerRunId,
                'journal/agent',
                BundleSource::Snapshot,
            ),
        ));
    }

    /**
     * The private files reserved with a snapshot.
     */
    private function extrasOf(ProjectBundleResource $bundle): ProjectBundleResource
    {
        $filters = ProjectBundleFilters::forProject($bundle->projectId)->only($bundle->extrasBundleId->get());

        return $this->domain(ProjectsApi::class)->findBundles($filters)->sole();
    }

    /**
     * Records a checked bundle file for cleanup to consider.
     */
    private function recordReady(
        ProjectBundleResource $bundle,
        BundleFiles $files,
        string $bytes,
        bool $private = false,
    ): void {
        $folder = $files->openFolder($bundle->projectId, $bundle->id);
        File::put($files->pathOf($folder), $bytes);
        $manifest = BundleManifestData::validateAndCreate([
            'bytes' => strlen($bytes),
            'digest' => hash('sha256', $bytes),
        ]);
        $packed = $private
            ? new Some(new PackedPrivateFiles($manifest))
            : new Some(new PackedBundle(self::COMMIT, $manifest));

        $this->dispatch(new RecordProjectBundleCommand($bundle->projectId, $bundle->id, $packed));
    }
}
