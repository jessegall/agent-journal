<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Mcp\Tools\IndexProjectsTool;

#[ToolTest(IndexProjectsTool::class)]
final class IndexProjectsToolTest extends EngineTestCase
{
    public function test_the_projects_come_a_page_at_a_time_and_the_ready_filter_leaves_those_without_files(): void
    {
        $this->actor();

        foreach (['Website', 'Journal'] as $name) {
            $this->dispatch(
                new CreateProjectCommand(
                    CreateProjectData::new(name: $name, folder: '/Users/someone/projects/'.strtolower($name)),
                ),
            );
        }

        JournalServer::tool(IndexProjectsTool::class, ['page_size' => 1])
            ->assertSee(['"name":"Journal"', '"total":2'])
            ->assertDontSee('"name":"Website"');

        JournalServer::tool(IndexProjectsTool::class, ['filter' => 'ready'])->assertSee('"total":0');
    }
}
