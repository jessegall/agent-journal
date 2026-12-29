<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\StartRepositoryData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\ProjectRepositorySource;
use Domain\Integrations\Tests\Support\CallsGithubApi;
use Domain\Projects\Commands\AllowFolderAgents\AllowFolderAgentsCommand;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Tests\Support\SeedsLinks;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectRepositorySource::class)]
final class ProjectRepositorySourceTest extends EngineTestCase
{
    use CallsGithubApi;
    use CountsDatabaseQueries;
    use SeedsLinks;

    /**
     * What Git gets for a repository it may not read, which it takes for one that is not there, and what gh gets.
     */
    private const array REFUSED = [404, 403];

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->startListedTurn([
            'github.com/*' => static fn (Request $sent) => $sent->hasHeader('Authorization')
                ? Http::response('refs')
                : Http::response('', 401),
            '*' => Http::response('[]', 200, ['Content-Type' => 'application/json']),
        ]);
    }

    public function test_the_repository_of_a_project_comes_along_and_a_project_without_one_opens_nothing(): void
    {
        $project = $this->projectOf($this->ada, 'https://github.com/acme/webshop.git');
        $elsewhere = $this->projectOf($this->ada, 'https://gitlab.com/acme/webshop.git');
        $empty = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Notes')))->id;

        $this->assertEquals(
            [new StartRepositoryData($project, 'acme/webshop', isOpened: true)],
            $this->repositoriesOf($project, $elsewhere, $empty),
        );
    }

    public function test_a_project_an_agent_made_stays_closed_until_its_repository_was_opened_in_a_chat(): void
    {
        $shop = $this->projectOf($this->agent, 'https://github.com/acme/webshop.git');

        $this->assertFalse($this->repositoriesOf($shop)[0]->isOpened);

        $this->listIn($this->chatOf($this->ada), 'acme/webshop');

        $this->assertTrue($this->repositoriesOf($shop)[0]->isOpened);
    }

    public function test_the_accounts_are_read_once_for_however_many_projects(): void
    {
        $shop = $this->projectOf($this->ada, 'https://github.com/acme/webshop.git');
        $site = $this->projectOf($this->ada, 'https://github.com/acme/site.git');
        $docs = $this->projectOf($this->ada, 'https://github.com/acme/docs.git');

        $reads = $this->queriesOn('integration_accounts', fn (): array => $this->repositoriesOf($shop, $site, $docs));

        $this->assertCount(1, $reads);
    }

    public function test_nothing_comes_along_where_new_chats_open_every_repository(): void
    {
        $shop = $this->projectOf($this->ada, 'https://github.com/acme/webshop.git');

        $this->seedAsCommand(
            fn () => $this->account->setInNewChats($this->ada, ChatAccountAccess::All, followingIds: []),
        );

        $this->assertSame([], $this->repositoriesOf($shop));
    }

    public function test_a_new_chat_reaches_the_repository_of_its_project_and_no_other(): void
    {
        $this->startChatInWebshop(isRepositoryOpened: true);

        $this->assertSame([200, 200], $this->statusesFor('acme/webshop'));
        $this->assertSame(self::REFUSED, $this->statusesFor('acme/site'));
    }

    #[TestWith(['acme/site'])]
    #[TestWith(['acme/webshop'])]
    public function test_a_new_chat_whose_user_kept_the_repository_closed_reaches_none(string $repository): void
    {
        $this->startChatInWebshop(isRepositoryOpened: false);

        $this->assertSame(self::REFUSED, $this->statusesFor($repository));
    }

    /**
     * The id of a project the actor made of the repository.
     */
    private function projectOf(Actor $owner, string $remote): string
    {
        return $this->asActor($owner, function () use ($remote): string {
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
        return $this->app->make(ProjectRepositorySource::class)->repositoriesOf(array_values($projects), $this->ada);
    }

    /**
     * Starts a chat of Ada in the project of acme/webshop, with a turn of its agent.
     */
    private function startChatInWebshop(bool $isRepositoryOpened): void
    {
        $project = $this->linkedProject('https://github.com/acme/webshop.git');

        $this->dispatch(new AllowFolderAgentsCommand($project->id));

        $data = CreateChatData::new('Spring sale', 'gpt-6-luna', 'high', isRepositoryOpened: $isRepositoryOpened);
        $command = new CreateChatCommand($this->codexAccount('Work'), $data, new Some($project->id));
        $chat = $this->asActor($this->ada, fn () => $this->dispatch($command));

        $this->runToken = 'a-run-token-for-the-new-chat';

        $this->dispatch(new CreateDriverRunCommand(
            $chat->agentActorId,
            $chat->inbox->id,
            DriverRun::hashOf($this->runToken),
            driver: StreamJsonDriver::class,
            workingFolder: None::create(),
        ));
    }

    /**
     * What Git and the command line get for the repository.
     *
     * @param  string  $repository
     * @return array{int, int}
     */
    private function statusesFor(string $repository): array
    {
        $git = $this->get("/git/github/{$repository}/info/refs?service=git-upload-pack", [
            'Authorization' => 'Basic '.base64_encode("journal:{$this->runToken}"),
        ]);

        return [
            $git->getStatusCode(),
            $this->githubRequest('GET', "api.github.com/repos/{$repository}/issues")->getStatusCode(),
        ];
    }
}
