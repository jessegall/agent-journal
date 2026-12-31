<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\ImportProject\ImportProjectCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Enums\ProjectSourceType;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Http\StoredProjectChoiceSource;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StoredProjectChoiceSource::class)]
final class StoredProjectChoiceSourceTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use EndsStorageWork;
    use SeedsStorage;

    public function test_a_project_linked_to_a_user_machine_without_a_copy_starts_its_chat_from_its_folder(): void
    {
        $actor = $this->actor();

        $this->readyProject();

        [$local, $code] = $this->waitingProject($actor, '/projects/local');

        $this->sendReport($local, $code);

        $choice = $this->choicesFor($actor)[1];

        $this->assertSame($local->id, $choice->option->value);
        $this->assertFalse($choice->option->isUnavailable);

        $this->assertSame(
            self::lineOf(ProjectSourceType::Machine, '~/journal'),
            $choice->option->note->get(),
        );

        $this->assertSame(Icon::Laptop, $choice->option->icon->get());
        $this->assertSame("cd '/Users/someone/journal' && journal", $choice->startCommand->get());
    }

    public function test_a_project_where_agents_may_work_on_the_user_machine_starts_its_chat_here(): void
    {
        $actor = $this->actor();
        $project = $this->projectWithFolderAgents($actor);

        $choice = $this->choicesFor($actor)[0];

        $this->assertSame($project->id, $choice->option->value);
        $this->assertTrue($choice->startCommand->isEmpty());
        $this->assertFalse($choice->folders[0]->isUnavailable);
        $this->assertTrue($this->app->make(StoredProjectChoiceSource::class)->offers($project->id));
    }

    public function test_a_project_in_a_server_folder_says_where_it_is_and_offers_both_workspaces(): void
    {
        $actor = $this->actor();

        $this->readyProject('/projects/atlas');

        $choice = $this->choicesFor($actor)[0];

        $this->assertSame(
            self::lineOf(ProjectSourceType::Server, '/projects/atlas'),
            $choice->option->note->get(),
        );

        $this->assertSame(Icon::Project, $choice->option->icon->get());
        $this->assertSame(['project-folder', 'separate-copy'], array_column($choice->folders, 'value'));
        $this->assertSame([false, false], array_column($choice->folders, 'isUnavailable'));
    }

    public function test_a_project_whose_files_are_being_prepared_is_listed_but_cannot_be_used_yet(): void
    {
        $this->agentsDocker();
        $actor = $this->actor();

        Queue::fake([PrepareProjectRepository::class]);

        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::newRepository('Garden planner')));

        $choice = $this->choicesFor($actor)[0];

        $this->assertSame($project->id, $choice->option->value);
        $this->assertTrue($choice->option->isUnavailable);
        $this->assertSame(__('projects.choices.preparing_line'), $choice->option->note->get());
        $this->assertFalse($this->app->make(StoredProjectChoiceSource::class)->offers($project->id));
    }

    public function test_a_project_whose_files_did_not_copy_can_be_tried_again(): void
    {
        $this->agentsDocker();
        $actor = $this->actor();

        Queue::fake([PrepareProjectVolume::class]);

        $fill = $this->dispatch(new ImportProjectCommand(
            CreateProjectData::clonedFrom('https://github.com/acme/web.git', 'main'),
        ));

        $this->dispatch(
            new UpdateStorageOperationCommand($fill->projectId, $fill->id, UpdateStorageOperationData::failedWith()),
        );

        $choice = $this->choicesFor($actor)[0];

        $this->assertSame(__('projects.choices.copy_failed_line'), $choice->option->note->get());
        $this->assertTrue($choice->option->isUnavailable);
    }

    public function test_a_project_whose_files_could_not_be_prepared_says_so(): void
    {
        $this->agentsDocker();
        $actor = $this->actor();

        Queue::fake([PrepareProjectRepository::class]);

        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::newRepository('Garden planner')));

        $operation = Project::query()->findOrFail($project->id)->allOperations()->sole();

        $this->recordWork(
            $project->id,
            $operation->id,
            StorageOperationStatus::Failed,
            StorageStepResultData::nothing(),
        );

        $choice = $this->choicesFor($actor)[0];

        $this->assertTrue($choice->option->isUnavailable);
        $this->assertSame(__('projects.choices.unready_line'), $choice->option->note->get());
    }

    public function test_a_project_with_git_stands_before_one_without_and_a_taken_folder_last(): void
    {
        $actor = $this->actor();
        $writer = $this->newActor();

        $plain = $this->readyProject('/projects/apple');
        $withGit = $this->readyProject('/projects/zebra');
        $taken = $this->readyProject('/projects/banana');

        $this->linkWithGit($withGit, '/Users/someone/zebra');
        $this->linkWithoutGit($taken, '/Users/someone/banana');

        $data = CreateStorageLockData::new('Ada');
        $storage = $taken->allReadySources()->sole();

        $this->dispatch(new CreateStorageLockCommand($taken->id, $storage->id, $writer->actorId(), $data));

        $choices = array_slice($this->choicesFor($actor), 0, 3);

        $actual = array_map(
            static fn (ProjectChoiceData $choice): string => $choice->option->value,
            $choices,
        );

        $this->assertSame([$withGit->id, $plain->id, $taken->id], $actual);

        $this->assertSame([false, false, true], array_map(
            static fn (ProjectChoiceData $choice): bool => $choice->option->isUnavailable,
            $choices,
        ));
    }

    public function test_the_choices_read_the_database_as_often_for_one_project_as_for_three(): void
    {
        $actor = $this->actor();

        $this->readyProject('/projects/apple');

        $readsOfOne = $this->readsOfChoicesFor($actor);

        $this->readyProject('/projects/zebra');
        $this->readyProject('/projects/banana');

        $this->assertSame($readsOfOne, $this->readsOfChoicesFor($actor));
    }

    /**
     * How often the choices read the database.
     */
    private function readsOfChoicesFor(Actor $actor): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $this->choicesFor($actor);

        return count(DB::getQueryLog());
    }

    /**
     * Links the project to a folder that reports a Git repository.
     */
    private function linkWithGit(Project $project, string $folder): void
    {
        $this->dispatch(new CreateProjectLinkCommand($project->id));

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get(), $folder);
    }

    /**
     * Links the project to a folder without a Git repository.
     */
    private function linkWithoutGit(Project $project, string $folder): void
    {
        $this->dispatch(new CreateProjectLinkCommand($project->id));

        $data = LinkProjectFolderData::new($this->linkOf($project)->oneTimeCode()->get(), 'laptop', $folder);

        $this->dispatch(new LinkProjectFolderCommand($project->id, $data));
    }

    /**
     * The projects the actor can choose, with the ways to connect one last.
     *
     * @param  Actor  $actor
     * @return list<ProjectChoiceData>
     */
    private function choicesFor(Actor $actor): array
    {
        return $this->app->make(StoredProjectChoiceSource::class)->choicesFor($actor);
    }

    /**
     * The line of a project whose files come from the location.
     */
    private static function lineOf(ProjectSourceType $type, string $location): string
    {
        return new ProjectSource($type, new Some($location))->line();
    }
}
