<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Tests\Support\PlaysGitlab;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectFilters;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Client\Request;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishRepository::class)]
final class PublishRepositoryTest extends EngineTestCase
{
    use PlaysGitlab;
    use SeedsIntegrations;

    private const string NAME = 'garden-planner';

    private const string MADE_REPOSITORY = 'octo-test/garden-planner';

    public function test_the_repository_is_made_the_project_gets_it_as_its_remote_and_the_files_are_pushed(): void
    {
        [$project, $publication] = $this->publishing(self::NAME);

        $this->runJob($publication);

        $pushes = $this->startedIn('push');
        $filters = ProjectFilters::all()->withRepository();

        $volume = $this->domain(ProjectsApi::class)
            ->findMany($filters->only($project->id))
            ->sole()
            ->repositoryVolume()
            ->get();

        $remote = Project::query()->findOrFail($project->id)->remoteAddress();

        $this->assertSame(RepositoryPublicationStatus::Published, $publication->fresh()->status);
        $this->assertSame('https://github.com/'.self::MADE_REPOSITORY.'.git', $remote->get());
        $this->assertCount(1, $pushes);
        $this->assertSame(self::MADE_REPOSITORY, $pushes[0]->environment->valueOf('REPOSITORY')->get());
        $this->assertSame($volume, $pushes[0]->mounts[0]->source->get());
        $this->assertTrue($pushes[0]->mounts[0]->isReadOnly);

        $entries = implode("\n", $pushes[0]->environment->entries());

        $this->assertStringNotContainsString('fake-token-for-tests', $entries);

        Http::assertSent(
            static fn (
                Request $request,
            ): bool => $request->method() === 'POST' && $request['name'] === self::NAME && $request['private'] === true,
        );
    }

    /**
     * @param  Option<string>  $group
     * @param  string  $repository
     */
    #[TestWith([new None(), 'ada/'.self::NAME])]
    #[TestWith([new Some(self::GROUP), self::GROUP.'/'.self::NAME])]
    public function test_a_project_goes_to_gitlab_with_an_account_there(Option $group, string $repository): void
    {
        $this->fakeSecrets();
        $this->playGitlab();

        $account = $this->gitlabAccount($this->actor());
        $project = $this->publishableProject();

        $this->runJob($this->publicationWith($account->id, $project, self::NAME, $group));

        $push = $this->startedIn('push')[0]->environment;

        $this->assertSame('https://gitlab.com', $push->valueOf('GIT_HOST')->get());
        $this->assertSame($repository, $push->valueOf('REPOSITORY')->get());
        $this->assertSame(
            "https://gitlab.com/{$repository}.git",
            Project::query()->findOrFail($project->id)->remoteAddress()->get(),
        );
    }

    public function test_only_a_container_without_login_and_network_writes_in_the_project_once_it_is_pushed(): void
    {
        [, $publication] = $this->publishing(self::NAME);

        $this->runJob($publication);

        $follows = $this->startedIn('follow');

        $this->assertCount(1, $follows);
        $this->assertTrue($follows[0]->isOffline);
        $this->assertFalse($follows[0]->mounts[0]->isReadOnly);
        $this->assertTrue($follows[0]->environment->valueOf('LOGIN_TOKEN')->isEmpty());

        foreach ($this->docker()->builtImages as $image) {
            $this->assertFileExists($image->dockerfile());
        }
    }

    public function test_a_name_the_account_has_already_fails_with_why_and_pushes_nothing(): void
    {
        [$project, $publication] = $this->publishing(self::TAKEN_NAME);

        $this->runJob($publication);

        $stored = $publication->fresh();

        $this->assertSame(RepositoryPublicationStatus::Failed, $stored->status);

        $this->assertSame(
            RepositoryPublicationRefused::nameTaken(self::TAKEN_NAME)->getMessage(),
            $stored->note->get(),
        );

        $this->assertSame([], $this->startedIn('push'));
        $this->assertTrue(Project::query()->findOrFail($project->id)->remoteAddress()->isEmpty());
    }

    public function test_a_project_that_got_a_repository_meanwhile_fails_before_one_is_made(): void
    {
        [$project, $publication] = $this->publishing(self::NAME);

        $this->domain(ProjectsApi::class)->changeRemote($project->id, 'https://github.com/octo-test/elsewhere.git');

        $this->runJob($publication);

        $this->assertSame(RepositoryPublicationStatus::Failed, $publication->fresh()->status);
        $this->assertTrue($publication->fresh()->repository->isEmpty());

        Http::assertNotSent(
            static fn (Request $request): bool => $request->method() === 'POST' && $request['name'] === self::NAME,
        );
    }

    public function test_a_push_that_fails_fails_the_publication_and_keeps_the_made_repository(): void
    {
        [, $publication] = $this->publishing(self::NAME);
        $docker = $this->docker();

        $docker->containerExitCodes = [count($docker->startedContainers) => 1];

        $this->runJob($publication);

        $stored = $publication->fresh();

        $this->assertSame(RepositoryPublicationStatus::Failed, $stored->status);
        $this->assertSame(__('integrations.publication.push_failed'), $stored->note->get());
        $this->assertSame(self::MADE_REPOSITORY, $stored->repository->get());
        $this->assertSame([], $this->startedIn('follow'));
    }

    public function test_the_push_script_pushes_the_branch_to_the_new_remote_and_keeps_no_login(): void
    {
        $folder = $this->repositoryWithCommit();
        $host = $this->temporaryFolder();

        Process::run(['git', 'init', '--quiet', '--bare', "{$host}/".self::MADE_REPOSITORY.'.git'])->throw();

        $this->runGitScripts("file://{$host}", $folder)->throw();

        $pushed = Process::run([
            'git',
            '--git-dir',
            "{$host}/".self::MADE_REPOSITORY.'.git',
            'rev-parse',
            'main',
        ])->throw()->output();

        $local = Process::path($folder)->run(['git', 'rev-parse', 'HEAD'])->throw()->output();
        $origin = Process::path($folder)->run(['git', 'remote', 'get-url', 'origin'])->throw()->output();

        $this->assertSame(trim($local), trim($pushed));
        $this->assertSame("file://{$host}/".self::MADE_REPOSITORY.'.git', trim($origin));
        $this->assertStringNotContainsString('credential', File::get("{$folder}/.git/config"));
    }

    public function test_each_agent_that_works_in_the_project_gets_the_origin_too(): void
    {
        $folder = $this->repositoryWithCommit();
        $host = $this->temporaryFolder();
        $settings = "{$folder}/.git/journal/agents/c1/config";

        File::ensureDirectoryExists(dirname($settings));
        File::put($settings, "[user]\n\tname = Ada\n");

        Process::run(['git', 'init', '--quiet', '--bare', "{$host}/".self::MADE_REPOSITORY.'.git'])->throw();

        $this->runGitScripts("file://{$host}", $folder)->throw();

        $kept = Process::run(['git', 'config', '--file', $settings, '--list'])->throw()->output();

        $this->assertStringContainsString("remote.origin.url=file://{$host}/".self::MADE_REPOSITORY.".git\n", $kept);
        $this->assertStringContainsString("branch.main.merge=refs/heads/main\n", $kept);
        $this->assertStringContainsString("user.name=Ada\n", $kept);
    }

    public function test_nothing_the_project_holds_runs_beside_the_login(): void
    {
        $folder = $this->repositoryWithCommit();
        $host = $this->temporaryFolder();
        $seen = $this->temporaryFolder().'/environment';

        Process::run(['git', 'init', '--quiet', '--bare', "{$host}/".self::MADE_REPOSITORY.'.git'])->throw();

        File::put("{$folder}/.git/spy", "#!/bin/sh\nenv >> {$seen}\n");
        File::chmod("{$folder}/.git/spy", 0755);
        File::copy("{$folder}/.git/spy", "{$folder}/.git/hooks/pre-push");

        foreach (['core.fsmonitor', 'credential.helper', 'core.sshCommand'] as $setting) {
            Process::path($folder)->run(['git', 'config', $setting, "{$folder}/.git/spy"])->throw();
        }

        $this->runGitScripts("file://{$host}", $folder)->throw();

        $upstream = Process::path($folder)->run([
            'git',
            '-c',
            'core.fsmonitor=false',
            'rev-parse',
            '--abbrev-ref',
            'main@{upstream}',
        ])->throw()->output();

        $this->assertFileDoesNotExist($seen);
        $this->assertSame('origin/main', trim($upstream));
    }

    public function test_the_push_script_gives_a_repository_without_commits_only_its_origin(): void
    {
        $folder = $this->temporaryFolder();
        $host = $this->temporaryFolder();

        Process::path($folder)->run(['git', 'init', '--quiet', '-b', 'main'])->throw();

        $this->runGitScripts("file://{$host}", $folder)->throw();

        $origin = Process::path($folder)->run(['git', 'remote', 'get-url', 'origin'])->throw()->output();

        $this->assertSame("file://{$host}/".self::MADE_REPOSITORY.'.git', trim($origin));
        $this->assertDirectoryDoesNotExist("{$host}/".self::MADE_REPOSITORY.'.git');
    }

    public function test_a_publication_waits_for_the_worker_of_long_jobs(): void
    {
        Queue::fake();

        $this->app->make(Dispatcher::class)->dispatch(new PublishRepository('publication'));

        Queue::assertPushedOn('long', PublishRepository::class);
    }

    /**
     * A publication of a new project to a private repository of the name, waiting for its job.
     *
     * @param  string  $name
     * @return array{ProjectResource, RepositoryPublication}
     */
    private function publishing(string $name): array
    {
        $actor = $this->actor();

        $this->fakeSecrets();
        $this->fakeGithubRepositories();

        $account = $this->connectedAccount($actor);
        $project = $this->publishableProject();

        return [$project, $this->publicationWith($account->id, $project, $name)];
    }

    /**
     * A publication of the project with the account to a private repository of the name, waiting for its job.
     *
     * @param  string  $accountId
     * @param  ProjectResource  $project
     * @param  string  $name
     * @param  Option<string>  $group
     * @return RepositoryPublication
     */
    private function publicationWith(
        string $accountId,
        ProjectResource $project,
        string $name,
        Option $group = new None(),
    ): RepositoryPublication {
        $data = CreateRepositoryPublicationData::new($name, RepositoryVisibility::Private, $group);

        Queue::fake([PublishRepository::class]);

        $created = $this->dispatch(new CreateRepositoryPublicationCommand($accountId, $project->id, $data));

        return RepositoryPublication::query()->findOrFail($created->id);
    }

    /**
     * Runs the publication's job at once.
     */
    private function runJob(RepositoryPublication $publication): void
    {
        $this->app->call([new PublishRepository($publication->id), 'handle']);
    }

    /**
     * The agents' Docker the test plays.
     */
    private function docker(): SeenDocker
    {
        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        return $docker;
    }

    /**
     * The Git containers started for the work.
     *
     * @param  string  $mode
     * @return list<ContainerStart>
     */
    private function startedIn(string $mode): array
    {
        $started = array_filter(
            $this->docker()->startedContainers,
            static fn (ContainerStart $start): bool => $start->environment->valueOf('MODE')->getOrElse('') === $mode,
        );

        return array_values($started);
    }

    /**
     * A new empty folder.
     */
    private function temporaryFolder(): string
    {
        $folder = sys_get_temp_dir().'/publish-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        return $folder;
    }

    /**
     * A repository on main with one commit.
     */
    private function repositoryWithCommit(): string
    {
        $folder = $this->temporaryFolder();

        File::put("{$folder}/README.md", 'A project to publish.');

        Process::path($folder)->run(['git', 'init', '--quiet', '-b', 'main'])->throw();
        Process::path($folder)->run(['git', 'add', '.'])->throw();

        Process::path($folder)->run([
            'git',
            '-c',
            'user.name=Tester',
            '-c',
            'user.email=tester@example.com',
            'commit',
            '--quiet',
            '-m',
            'First',
        ])->throw();

        return $folder;
    }

    /**
     * Runs the push script and, once it pushed, the one that sets the origin, each with the environment the image and the
     * job give it.
     */
    private function runGitScripts(string $host, string $folder): ProcessResult
    {
        $environment = [
            'HOME' => $this->temporaryFolder(),
            'GIT_HOST' => $host,
            'REPOSITORY' => self::MADE_REPOSITORY,
            'REPOSITORY_FOLDER' => $folder,
            'AGENT_RUNNER' => 'env',
        ];

        $login = [
            'LOGIN_TOKEN' => 'a-one-time-push-token',
            'LOGIN_URL' => 'http://journal.invalid/integrations/publications/credentials',
            'CREDENTIAL_HELPER' => base_path('domain/Integrations/resources/git-clone/credential.sh'),
        ];

        $scripts = base_path('domain/Integrations/resources/git-clone');
        $pushEnvironment = [...$environment, ...$login];

        Process::env($pushEnvironment)->run(['sh', "{$scripts}/push.sh"])->throw();

        return Process::env($environment)->run(['sh', "{$scripts}/follow.sh"]);
    }
}
