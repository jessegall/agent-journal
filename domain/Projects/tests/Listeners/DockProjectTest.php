<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Listeners\DockProject;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsApi;

#[Tests(DockProject::class)]
final class DockProjectTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_project_an_agent_makes_is_docked_in_its_chat(): void
    {
        $chatId = $this->workingChat();

        $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }
}
