<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Events;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Events\ProjectDeleted;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectDeleted::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ProjectDeletedTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_project_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();
        $projectId = $this->createProject();

        $this->dispatch(new DeleteProjectCommand($projectId, DeleteProjectData::new()));

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * Makes a project with a folder and gives back its id.
     */
    private function createProject(): string
    {
        return $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Journal', folder: '/Users/someone/projects/agent-journal'),
            ),
        )
            ->id;
    }
}
