<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Jobs\DockNewProject;

#[Tests(DockNewProject::class)]
final class DockNewProjectTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_project_an_agent_makes_is_docked_in_its_chat(): void
    {
        $chatId = $this->workingChat();

        $this->createProject();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_without_chat_a_project_is_made_and_docked_nowhere(): void
    {
        $chatId = $this->workingChat();

        $this->switchOff(ChatDomain::class);

        $this->createProject();

        $this->assertDatabaseCount('projects', 1);
        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * Makes a project with a folder.
     */
    private function createProject(): void
    {
        $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Journal', folder: '/Users/someone/projects/agent-journal'),
            ),
        );
    }

    /**
     * Runs the journal from here on without the domain.
     *
     * @param  class-string  $domain
     */
    private function switchOff(string $domain): void
    {
        $domains = array_diff(config('journal.domains'), [$domain]);

        config(['journal.domains' => array_values($domains)]);

        $this->app->forgetInstance(DomainRegistry::class);
        $this->app->forgetInstance(CommandBus::class);
    }
}
