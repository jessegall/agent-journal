<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Data\StartRepositoryData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\ProjectStartRepositories;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ProjectStartRepositories::class)]
final class ProjectStartRepositoriesTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_the_repository_of_a_project_comes_along_and_a_project_without_one_opens_nothing(): void
    {
        $shop = $this->projectOf($this->ada, 'https://github.com/acme/webshop.git');
        $elsewhere = $this->projectOf($this->ada, 'https://gitlab.com/acme/webshop.git');
        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Notes')))->id;

        $this->assertEquals(
            [new StartRepositoryData($shop, 'acme/webshop', isOpened: true)],
            $this->repositoriesOf($shop, $elsewhere, $empty),
        );
    }

    public function test_a_project_an_agent_made_stays_closed_until_its_repository_was_opened_in_a_chat(): void
    {
        $shop = $this->projectOf($this->agent, 'https://github.com/acme/webshop.git');

        $this->assertFalse($this->repositoriesOf($shop)[0]->isOpened);

        $this->listIn($this->chatOf($this->ada), 'acme/webshop');

        $this->assertTrue($this->repositoriesOf($shop)[0]->isOpened);
    }

    public function test_nothing_comes_along_where_new_chats_open_every_repository(): void
    {
        $shop = $this->projectOf($this->ada, 'https://github.com/acme/webshop.git');

        $this->seedAsCommand(
            fn () => $this->account->setInNewChats($this->ada, ChatAccountAccess::All, followingIds: []),
        );

        $this->assertSame([], $this->repositoriesOf($shop));
    }

    /**
     * The id of a project the actor made of the repository.
     */
    private function projectOf(Actor $maker, string $remote): string
    {
        return $this->asActor($maker, function () use ($remote): string {
            $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Webshop')));

            $this->dispatch(new UpdateProjectCommand($project->id, UpdateProjectData::withRemote($remote)));

            return $project->id;
        });
    }

    /**
     * What the projects open for Ada.
     *
     * @param  string  ...$projects
     * @return list<StartRepositoryData>
     */
    private function repositoriesOf(string ...$projects): array
    {
        return $this->app->make(ProjectStartRepositories::class)->repositoriesOf(array_values($projects), $this->ada);
    }
}
