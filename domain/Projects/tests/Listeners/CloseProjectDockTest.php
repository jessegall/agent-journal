<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Listeners\CloseProjectDock;
use Domain\Projects\ProjectsApi;

#[Tests(CloseProjectDock::class)]
final class CloseProjectDockTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_project_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();

        $project = $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));

        $this->domain(ProjectsApi::class)->delete($project->id);

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
