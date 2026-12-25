<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Integrations\Http\ProjectStartRepositories;
use Domain\Integrations\Tests\Support\CallsGithubApi;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateProjectData;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * Starts a chat in a project as a user does, and has its agent reach GitHub with Git and with the command line.
 */
#[Tests(ProjectStartRepositories::class)]
final class NewChatReachTest extends EngineTestCase
{
    use CallsGithubApi;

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

    public function test_a_new_chat_reaches_the_repository_of_its_project_and_no_other(): void
    {
        $this->startChatInWebshop(isRepositoryOpened: true);

        $this->assertSame([200, 200], $this->statusesFor('acme/webshop'));
        $this->assertSame([403, 403], $this->statusesFor('acme/site'));
    }

    #[TestWith(['acme/webshop'])]
    #[TestWith(['acme/site'])]
    public function test_a_new_chat_whose_user_kept_the_repository_closed_reaches_none(string $repository): void
    {
        $this->startChatInWebshop(isRepositoryOpened: false);

        $this->assertSame([403, 403], $this->statusesFor($repository));
    }

    /**
     * Starts a chat of Ada in the project of acme/webshop, with a turn of its agent.
     */
    private function startChatInWebshop(bool $isRepositoryOpened): void
    {
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Webshop')));
        $remote = UpdateProjectData::withRemote('https://github.com/acme/webshop.git');

        $this->dispatch(new UpdateProjectCommand($project->id, $remote));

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
