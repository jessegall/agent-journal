<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Jobs\PublishRepository;
use Domain\Integrations\Models\RepositoryPublication;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectFilters;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Http\Client\Request;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(PublishRepository::class)]
final class PublishRepositoryTest extends EngineTestCase
{
    use SeedsIntegrations;

    /**
     * The name.
     */
    private const string NAME = 'garden-planner';

    /**
     * The made repository.
     */
    private const string MADE_REPOSITORY = 'octo-test/garden-planner';

    public function test_the_repository_is_made_the_project_gets_it_as_its_remote_and_the_files_are_pushed(): void
    {
        [$project, $publication] = $this->publishing(self::NAME);

        $this->runJob($publication);

        $pushes = $this->pushes();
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

        $entries = implode("\n", $pushes[0]->environment->entries());

        $this->assertStringNotContainsString('fake-token-for-tests', $entries);

        Http::assertSent(
            static fn (
                Request $request,
            ): bool => $request->method() === 'POST' && $request['name'] === self::NAME && $request['private'] === true,
        );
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

        $this->assertSame([], $this->pushes());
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
    }

    public function test_the_push_script_pushes_the_branch_to_the_new_remote_and_keeps_no_login(): void
    {
        $folder = $this->repositoryWithCommit();
        $host = $this->temporaryFolder();

        Process::run(['git', 'init', '--quiet', '--bare', "{$host}/".self::MADE_REPOSITORY.'.git'])->throw();

        $this->runPushScript("file://{$host}", $folder)->throw();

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

        $this->runPushScript("file://{$host}", $folder)->throw();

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

        $this->runPushScript("file://{$host}", $folder)->throw();

        $origin = Process::path($folder)->run(['git', 'remote', 'get-url', 'origin'])->throw()->output();

        $this->assertSame("file://{$host}/".self::MADE_REPOSITORY.'.git', trim($origin));
        $this->assertDirectoryDoesNotExist("{$host}/".self::MADE_REPOSITORY.'.git');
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

        $data = CreateRepositoryPublicationData::new($name, RepositoryVisibility::Private);

        Queue::fake([PublishRepository::class]);

        $created = $this->dispatch(new CreateRepositoryPublicationCommand($account->id, $project->id, $data));

        return [$project, RepositoryPublication::query()->findOrFail($created->id)];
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
     * The push containers started.
     *
     * @return list<ContainerStart>
     */
    private function pushes(): array
    {
        $pushes = array_filter(
            $this->docker()->startedContainers,
            static fn (ContainerStart $start): bool => ($start->environment->valueOf('MODE')->getOrElse('')) === 'push',
        );

        return array_values($pushes);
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
     * Runs the push script with the environment the image and the job give it.
     */
    private function runPushScript(string $host, string $folder): ProcessResult
    {
        $environment = [
            'HOME' => $this->temporaryFolder(),
            'GIT_HOST' => $host,
            'REPOSITORY' => self::MADE_REPOSITORY,
            'REPOSITORY_FOLDER' => $folder,
            'LOGIN_TOKEN' => 'a-one-time-push-token',
            'LOGIN_URL' => 'http://journal.invalid/integrations/publications/credentials',
            'CREDENTIAL_HELPER' => base_path('domain/Integrations/resources/git-clone/credential.sh'),
            'AGENT_RUNNER' => 'env',
        ];

        $script = base_path('domain/Integrations/resources/git-clone/push.sh');

        return Process::env($environment)->run(['sh', $script]);
    }
}
