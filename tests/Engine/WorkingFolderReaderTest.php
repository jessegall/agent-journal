<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ConfirmProjectCheckout\ConfirmProjectCheckoutCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\SeedsStorage;

#[EngineTest(WorkingFolderReader::class)]
final class WorkingFolderReaderTest extends EngineTestCase
{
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

        $data = ConfirmProjectCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->dispatch(new ConfirmProjectCheckoutCommand($checkout->project_id, $checkout->id, $checkout->operation_id, $checkout->generation, $data));

        $folder = $this->app->make(WorkingFolderReader::class)->folderOf($actor);

        $this->assertSame(ProjectFolderSource::FOLDER, $folder->path);
        $this->assertSame(ProjectFolderSource::FOLDER, $folder->mounts[0]->target);
    }

    public function test_a_folder_still_being_prepared_is_refused(): void
    {
        $actor = $this->actor();

        $this->checkoutOf(FolderMode::SeparateCopy);

        $this->expectExceptionObject(ProjectRefused::folderPreparing());

        $this->app->make(WorkingFolderReader::class)->folderOf($actor);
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
}
