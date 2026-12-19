<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Enums\Icon;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Http\StoredProjectChoiceSource;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;

#[Tests(StoredProjectChoiceSource::class)]
final class StoredProjectChoiceSourceTest extends EngineTestCase
{
    use EndsStorageWork;
    use SeedsLinks;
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
            __('projects.choices.source.machine', ['folder' => '~/journal']),
            $choice->option->note->get(),
        );

        $this->assertSame(Icon::Laptop, $choice->option->icon->get());
        $this->assertSame("cd '/Users/someone/journal' && journal", $choice->startCommand->get());
    }

    public function test_a_project_in_a_server_folder_says_where_it_is_and_offers_both_workspaces(): void
    {
        $actor = $this->actor();

        $this->readyProject('/projects/atlas');

        $choice = $this->choicesFor($actor)[0];

        $this->assertSame(
            __('projects.choices.source.server', ['folder' => '/projects/atlas']),
            $choice->option->note->get(),
        );

        $this->assertSame(Icon::Project, $choice->option->icon->get());
        $this->assertSame(['project-folder', 'separate-copy'], array_column($choice->folders, 'value'));
        $this->assertSame([false, false], array_column($choice->folders, 'isUnavailable'));
    }

    public function test_a_project_whose_files_are_being_prepared_is_listed_but_cannot_be_used_yet(): void
    {
        $actor = $this->actor();

        Queue::fake([PrepareProjectRepository::class]);

        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::newRepository('Garden planner')));

        $choice = $this->choicesFor($actor)[0];

        $this->assertSame($project->id, $choice->option->value);
        $this->assertTrue($choice->option->isUnavailable);
        $this->assertSame(__('projects.choices.preparing_line'), $choice->option->note->get());
        $this->assertFalse($this->app->make(StoredProjectChoiceSource::class)->offers($project->id));
    }

    public function test_a_project_whose_files_could_not_be_prepared_says_so(): void
    {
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
}
