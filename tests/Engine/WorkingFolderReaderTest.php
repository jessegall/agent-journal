<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Support\ConnectionFolderResolver;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use PhpOption\None;

#[EngineTest(WorkingFolderReader::class)]
final class WorkingFolderReaderTest extends EngineTestCase
{
    use EndsStorageWork;
    use SeedsLinks;
    use SeedsStorage;

    public function test_an_actor_without_a_project_works_in_its_scratch_folder(): void
    {
        $folder = $this->app->make(WorkingFolderReader::class)->folderOf($this->actor());

        $this->assertSame(WorkingFolderReader::SCRATCH_FOLDER, $folder->path);
        $this->assertSame([], $folder->mounts);
    }

    public function test_an_actor_with_a_ready_folder_works_in_it_with_its_storage_mounted(): void
    {
        $actor = $this->actor();
        $checkout = $this->checkoutOf(FolderMode::ProjectFolder);

        $data = PreparedCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->confirmCheckout($checkout, $data);

        $folder = $this->app->make(WorkingFolderReader::class)->folderOf($actor);

        $this->assertSame(ProjectFolderSource::FOLDER, $folder->path);
        $this->assertSame(ProjectFolderSource::FOLDER, $folder->mounts[0]->target);
        $this->assertCount(1, $folder->mounts);
    }

    public function test_a_linked_project_folder_hides_the_journals_address_and_key_from_the_actor(): void
    {
        $actor = $this->actor();
        $checkout = $this->checkoutOf(FolderMode::ProjectFolder);

        $this->linkProject($checkout->project);

        $data = PreparedCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->confirmCheckout($checkout, $data);

        $folder = $this->app->make(WorkingFolderReader::class)->folderOf($actor);
        $targets = array_map(self::targetOf(...), $folder->mounts);
        $connectionFolder = ProjectFolderSource::FOLDER.'/.journal/'.ConnectionFolderResolver::nameOf(url('/'));

        $this->assertContains($connectionFolder, $targets);
        $this->assertNotContains(ProjectFolderSource::FOLDER.'/.journal', $targets);
    }

    public function test_a_folder_still_being_prepared_is_refused(): void
    {
        $actor = $this->actor();

        $this->checkoutOf(FolderMode::SeparateCopy);

        $this->expectExceptionObject(ProjectRefused::folderPreparing());

        $this->app->make(WorkingFolderReader::class)->folderOf($actor);
    }

    public function test_a_folder_the_last_inspection_found_missing_is_refused(): void
    {
        $actor = $this->actor();
        $checkout = $this->checkoutOf(FolderMode::ProjectFolder);
        $confirmData = PreparedCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->confirmCheckout($checkout, $confirmData);

        $inspection = StorageInspectionData::from([
            'storageId' => $checkout->storage_id,
            'generation' => $this->generationOf($checkout),
            'status' => ProjectStorageStatus::Missing,
            'freeBytes' => None::create(),
            'totalBytes' => None::create(),
        ]);

        $inspections = RecordStorageInspectionData::from(['inspections' => [$inspection]]);

        $this->dispatch(new RecordStorageInspectionCommand($checkout->project_id, $inspections));

        $this->expectExceptionObject(ProjectRefused::folderChanged());

        $this->app->make(WorkingFolderReader::class)->folderOf($actor);
    }

    public function test_a_separate_copy_whose_volume_vanished_is_refused_and_found_missing(): void
    {
        $actor = $this->actor();
        $checkout = $this->checkoutOf(FolderMode::SeparateCopy);
        $docker = $this->agentsDocker();

        $docker->output = 'commit '.str_repeat('a', 40)."\nbranch journal/1/copy\n";

        new PrepareProjectCheckout($checkout->project_id, $checkout->operation_id)->handle($this->app->make(CommandBus::class));

        $docker->volumes = [];

        $this->assertThrows(fn () => $this->app->make(WorkingFolderReader::class)->folderOf($actor), ProjectRefused::class);

        $project = Project::query()->findOrFail($checkout->project_id);

        $this->assertSame(ProjectStorageStatus::Missing, $project->getStorage($checkout->storage_id)->status);
    }

    /**
     * The generation of the place the checkout works in.
     */
    private function generationOf(ProjectCheckout $checkout): string
    {
        $project = $this->domain(ProjectsApi::class)->findOrFail($checkout->project_id);

        return $project->getStorage($checkout->storage_id)->generation;
    }

    /**
     * The signed-in actor's new checkout of a ready project.
     */
    private function checkoutOf(FolderMode $mode): ProjectCheckout
    {
        $project = $this->readyProject();
        $data = CreateProjectCheckoutData::from(['mode' => $mode]);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));

        return ProjectCheckout::query()->findOrFail($created->id);
    }

    /**
     * Links the project to a folder on a machine, as the link script does.
     */
    private function linkProject(Project $project): void
    {
        $this->domain(ProjectsApi::class)->createLink($project->id);

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get());
        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));
    }

    /**
     * Where a mount is seen in the container.
     */
    private static function targetOf(Mount $mount): string
    {
        return $mount->target;
    }
}
