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
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Jobs\UndockProject;

#[Tests(UndockProject::class)]
final class UndockProjectTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_project_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();
        $projectId = $this->createProject();

        $this->dispatch(new DeleteProjectCommand($projectId, DeleteProjectData::new()));

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    public function test_without_chat_a_project_is_deleted_and_its_card_left_alone(): void
    {
        $chatId = $this->workingChat();
        $projectId = $this->createProject();

        $this->switchOff(ChatDomain::class);

        $this->dispatch(new DeleteProjectCommand($projectId, DeleteProjectData::new()));

        $this->assertDatabaseCount('projects', 0);
        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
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
