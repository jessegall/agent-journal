<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Exceptions\ProjectRefused;

#[Tests(CreateProjectCommand::class)]
final class CreateProjectTest extends EngineTestCase
{
    private const string SAMPLE_AGENT_JOURNAL = 'Agent journal';

    public function test_a_project_gets_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateProjectCommand($authenticatedActorId, CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/Users/someone/projects/agent-journal',
        ])));

        $second = $this->dispatch(new CreateProjectCommand($authenticatedActorId, CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/Users/someone/projects/agent-journal',
        ])));

        $this->assertSame(self::SAMPLE_AGENT_JOURNAL, $first->name);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(ProjectCreated::class, fn (ProjectCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $command = new CreateProjectCommand($this->actor()->getKey(), CreateProjectData::from([
            'name' => '  ',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ProjectRefused::class);
        $this->assertDatabaseCount('projects', 0);
    }
}
