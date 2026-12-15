<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateProjectCommand::class)]
final class CreateProjectTest extends EngineTestCase
{
    use SeedsStorage;

    private const string SAMPLE_AGENT_JOURNAL = 'Agent journal';

    public function test_a_project_gets_the_next_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/Users/someone/projects/agent-journal',
        ])));

        $second = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/Users/someone/projects/agent-journal',
        ])));

        $this->assertSame(self::SAMPLE_AGENT_JOURNAL, $first->name);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(ProjectCreated::class, fn (ProjectCreated $event) => $event->number === $second->number);
    }

    public function test_a_folder_of_the_server_waits_for_access_like_a_connected_one(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/srv/work/atlas',
        ])));

        $storage = $this->domain(ProjectsApi::class)->findOrFail($created->id)->allStorages()->sole();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->status);

        $this->assertSame(implode(' ', [
            'give',
            $storage->id,
            '/srv/work/atlas',
        ])."\n", file_get_contents("{$exports}/asked.list"));
    }

    public function test_a_blank_name_is_refused(): void
    {
        $this->actor();

        $command = new CreateProjectCommand(CreateProjectData::from([
            'name' => '  ',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('projects', 0);
    }
}
