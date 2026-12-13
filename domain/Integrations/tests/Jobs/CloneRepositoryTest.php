<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\FakeSecretStorage;
use Closure;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\ProjectsApi;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Mockery;

#[Tests(CloneRepository::class)]
final class CloneRepositoryTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string TOKEN = 'ghp_a-fake-token-for-the-test';

    private FakeSecretStorage $secrets;

    /**
     * @var list<ContainerStart>
     */
    private array $started = [];

    public function test_the_clone_script_clones_into_its_folder_and_keeps_no_token(): void
    {
        $folder = $this->temporaryFolder();
        $host = $this->repositoryHostWith('jessegall/journal');

        $this->runCloneScript($host, 'jessegall/journal', $folder)->throw();

        $this->assertFileExists("{$folder}/README.md");
        $this->assertStringNotContainsString(self::TOKEN, File::get("{$folder}/.git/config"));
    }

    public function test_the_clone_script_refuses_a_folder_that_is_not_empty(): void
    {
        $folder = $this->temporaryFolder();

        File::put("{$folder}/kept.txt", 'kept');

        $host = $this->repositoryHostWith('jessegall/journal');

        $result = $this->runCloneScript($host, 'jessegall/journal', $folder);

        $this->assertTrue($result->failed());
        $this->assertFileDoesNotExist("{$folder}/README.md");
    }

    public function test_a_clone_that_succeeds_marks_the_import_cloned_and_adds_no_second_project(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->runJob($import);

        $this->assertDatabaseHas('repository_imports', ['id' => $import->id, 'status' => 'cloned']);
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_the_container_gets_the_token_as_an_environment_value_and_the_project_volume_mounted(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->runJob($import);

        $this->assertCount(1, $this->started);

        $start = $this->started[0];

        $this->assertSame('fake-token-for-tests', $start->environment['GITHUB_TOKEN']);
        $this->assertSame(self::READABLE_REPOSITORY, $start->environment['REPOSITORY']);

        $volume = $this->domain(ProjectsApi::class)->findOrFail($import->projectId->get())->allVolumeStorages()->sole()->location;

        $this->assertSame($volume, $start->mounts[0]->source);
        $this->assertSame('/clone', $start->mounts[0]->target);
    }

    public function test_a_clone_that_fails_marks_the_import_failed(): void
    {
        $import = $this->waitingImport(exitCode: 128);

        $this->runJob($import);

        $this->assertDatabaseHas('repository_imports', ['id' => $import->id, 'status' => 'failed']);
    }

    public function test_an_import_that_is_no_longer_waiting_is_not_cloned_again(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->runJob($import);

        $this->started = [];

        $this->runJob($import);

        $this->assertSame([], $this->started);
    }

    public function test_an_unreadable_secret_fails_the_import_without_starting_a_container(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->secrets->erase('k2-'.str_pad('1', 26, '0', STR_PAD_LEFT));

        $this->runJob($import);

        $this->assertSame([], $this->started);
        $this->assertDatabaseHas('repository_imports', ['id' => $import->id, 'status' => 'failed']);
    }

    /**
     * @return void
     */
    private function runJob(RepositoryImportResource $import): void
    {
        $this->app->call([new CloneRepository($import->id), 'handle']);
    }

    /**
     * A waiting import of a connected account, with a Docker whose clone ends with the exit code.
     */
    private function waitingImport(int $exitCode): RepositoryImportResource
    {
        $this->secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $actor = $this->actor();
        $account = $this->connectedAccount($actor);

        Queue::fake();

        $this->agentsDisk();

        $data = $this->importData();
        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $data));
        $project = $this->domain(ProjectsApi::class)->findOrFail($import->projectId->get());
        $preparing = new PrepareProjectVolume($project->id, $project->allOperations()->sole()->id);

        $this->app->make(Dispatcher::class)->dispatchSync($preparing);

        $this->app->instance(DockerService::class, $this->dockerEndingWith($exitCode));

        return $import;
    }

    /**
     * @return DockerService
     */
    private function dockerEndingWith(int $exitCode): DockerService
    {
        $docker = Mockery::mock(DockerService::class);

        $docker->shouldReceive('buildImage')->with(Mockery::type(DockerImage::class));

        $docker->shouldReceive('withTemporaryContainer')->andReturnUsing(function (ContainerStart $start, Closure $work) {
            $this->started[] = $start;

            return $work(Container::from(['id' => 'container-1', 'name' => $start->name]));
        });

        $docker->shouldReceive('waitForExit')->andReturn($exitCode);

        return $docker;
    }

    /**
     * An empty folder of its own under the system's temporary folder.
     */
    private function temporaryFolder(): string
    {
        $folder = sys_get_temp_dir().'/clone-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        return $folder;
    }

    /**
     * A local host serving one bare repository by its owner and name, holding one commit with a README.
     */
    private function repositoryHostWith(string $repository): string
    {
        $work = $this->temporaryFolder();
        $host = $this->temporaryFolder();

        File::put("{$work}/README.md", 'A repository to clone.');

        Process::path($work)->run(['git', 'init', '--quiet'])->throw();
        Process::path($work)->run(['git', 'add', 'README.md'])->throw();

        Process::path($work)
            ->run([
                'git',
                '-c',
                'user.name=Tester',
                '-c',
                'user.email=tester@example.com',
                'commit',
                '--quiet',
                '-m',
                'First',
            ])
            ->throw();

        Process::run(['git', 'clone', '--quiet', '--bare', $work, "{$host}/{$repository}.git"])->throw();

        return "file://{$host}";
    }

    /**
     * Runs the clone image's script with the environment the image and the job give it.
     */
    private function runCloneScript(string $host, string $repository, string $folder): ProcessResult
    {
        $owner = getmyuid().':'.getmygid();

        $environment = [
            'GIT_HOST' => $host,
            'REPOSITORY' => $repository,
            'CLONE_FOLDER' => $folder,
            'GITHUB_TOKEN' => self::TOKEN,
            'AGENT_OWNER' => $owner,
        ];

        $script = base_path('domain/Integrations/resources/git-clone/clone.sh');

        return Process::env($environment)->run(['sh', $script]);
    }
}
