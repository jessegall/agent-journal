<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Projects\Commands\CreateProject\CreateProjectCommand;
use App\Deprecated\Projects\Events\ProjectCreated;
use App\Deprecated\Projects\Models\Project;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A project of a new key is made with its folder named after its label, and a second project of the same label gets
 * the end of its id added; a key that already has a project finds it and makes nothing twice.
 */
#[TestsCommand(CreateProjectCommand::class)]
final class CreateProjectTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_folder_is_named_after_the_label(): void
    {
        $this->create('orchard-one', 'Orchard');

        $this->assertSame('orchard', Project::query()->withKey('orchard-one')->sole()->folder_name);
    }

    public function test_a_new_project_refreshes_the_projects_and_agent_lists(): void
    {
        $this->journal->observeEvents(ProjectCreated::class);

        $this->create('orchard-one', 'Orchard');

        $this->journal->assertEvent(
            ProjectCreated::class,
            fn (ProjectCreated $created) => array_map(
                fn (ListSubject $subject) => $subject->eventName(),
                iterator_to_array($created->listSubjects(), false),
            ) === [PageData::Projects->eventName(), PageData::AgentsList->eventName()],
        );
    }

    public function test_creating_a_key_again_finds_its_project_and_makes_nothing_twice(): void
    {
        $this->create('orchard-one', 'Orchard');
        $this->create('orchard-one', 'Orchard');

        $this->assertSame(1, Project::query()->withKey('orchard-one')->count());
    }

    public function test_a_taken_folder_name_gets_the_end_of_the_id(): void
    {
        $this->create('orchard-one', 'Orchard');
        $this->create('orchard-two', 'Orchard');

        $second = Project::query()->withKey('orchard-two')->sole();
        $suffix = strtolower(substr($second->id, -6));

        $this->assertSame("orchard-{$suffix}", $second->folder_name);
    }

    private function create(string $key, string $label): void
    {
        $this->app->make(JournalCommandDispatcher::class)->run('projects local-provision', new CreateProjectCommand($key, $label));
    }
}
