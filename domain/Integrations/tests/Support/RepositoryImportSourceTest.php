<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Support\ImportStatusReader;
use Domain\Integrations\Support\RepositoryImportSource;
use Domain\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\ImportStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Jobs\BringProjectFiles;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\FakeSecretStorage;

#[TestSubject(RepositoryImportSource::class)]
final class RepositoryImportSourceTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string TOKEN = 'ghp_a-fake-token-for-the-test';

    private FakeSecretStorage $secrets;

    private SeenDocker $docker;

    public function test_the_clone_script_clones_the_commit_on_its_branch_and_keeps_no_login(): void
    {
        $folder = $this->temporaryFolder();
        [$host, $commit] = $this->repositoryHostWith('jessegall/journal', '');

        $this->runCloneScript($host, 'jessegall/journal', $commit, $folder)->throw();

        $head = Process::path($folder)->run(['git', 'rev-parse', 'HEAD'])->output();
        $branch = Process::path($folder)->run(['git', 'branch', '--show-current'])->output();

        $this->assertFileExists("{$folder}/README.md");
        $this->assertSame($commit, trim($head));
        $this->assertSame('main', trim($branch));
        $this->assertStringNotContainsString('credential', File::get("{$folder}/.git/config"));
    }

    public function test_the_clone_script_gives_an_empty_repository_its_remote_and_a_first_commit_that_stays_here(): void
    {
        $folder = $this->temporaryFolder();
        $host = $this->temporaryFolder();
        $remote = "{$host}/jessegall/empty.git";

        Process::run(['git', 'init', '--quiet', '--bare', $remote])->throw();

        $this->runCloneScript($host, 'jessegall/empty', new None(), $folder)->throw();

        $git = Process::path($folder);
        $commits = $git->run(['git', 'rev-list', '--count', 'HEAD'])->output();
        $branch = $git->run(['git', 'branch', '--show-current'])->output();
        $origin = $git->run(['git', 'remote', 'get-url', 'origin'])->output();
        $pushed = Process::path($remote)->run(['git', 'for-each-ref'])->output();

        $this->assertSame('1', trim($commits));
        $this->assertSame('main', trim($branch));
        $this->assertSame($remote, trim($origin));
        $this->assertSame('', trim($pushed));
    }

    public function test_the_clone_script_clones_a_branch_that_is_not_the_default_one(): void
    {
        $folder = $this->temporaryFolder();
        [$host] = $this->repositoryHostWith('jessegall/journal', '');
        $commit = $this->pushBranchTo($host, 'jessegall/journal', 'version-6');

        $this->runCloneScript($host, 'jessegall/journal', $commit, $folder, 'version-6')->throw();

        $head = Process::path($folder)->run(['git', 'rev-parse', 'HEAD'])->output();
        $branch = Process::path($folder)->run(['git', 'branch', '--show-current'])->output();

        $this->assertFileExists("{$folder}/ONLY-HERE.md");
        $this->assertSame($commit, trim($head));
        $this->assertSame('version-6', trim($branch));
    }

    public function test_the_clone_script_refuses_a_folder_that_is_not_empty(): void
    {
        $folder = $this->temporaryFolder();

        File::put("{$folder}/kept.txt", 'kept');

        [$host, $commit] = $this->repositoryHostWith('jessegall/journal', '');

        $result = $this->runCloneScript($host, 'jessegall/journal', $commit, $folder);

        $this->assertTrue($result->failed());
        $this->assertFileDoesNotExist("{$folder}/README.md");
    }

    public function test_the_clone_script_says_when_the_commit_is_gone(): void
    {
        [$host] = $this->repositoryHostWith('jessegall/journal', '');

        $result = $this->runCloneScript($host, 'jessegall/journal', str_repeat('a', 40), $this->temporaryFolder());

        $this->assertSame(3, $result->exitCode());
    }

    public function test_the_clone_script_does_not_pass_a_repository_with_git_lfs_for_a_whole_one(): void
    {
        [$host, $commit] = $this->repositoryHostWith(
            'jessegall/journal',
            "*.psd filter=lfs diff=lfs merge=lfs -text\n",
        );

        $result = $this->runCloneScript($host, 'jessegall/journal', $commit, $this->temporaryFolder());

        $this->assertSame(4, $result->exitCode());
    }

    public function test_a_clone_that_succeeds_marks_the_import_cloned_and_adds_no_second_project(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->runJob($import);

        $this->assertSame(ImportStatus::Filled, $this->statusOf($import));

        $this->assertCount(1, Project::query()->newestNumberFirst()->listable()->get());
    }

    public function test_a_good_clone_makes_the_project_s_files_ready(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->runJob($import);
        $this->runJob($import);

        $project = $this->domain(ProjectsApi::class)->findOrFailById($import->projectId->get());

        $fill = Project::query()->findOrFail($project->id)->allOperations()
            ->firstWhere('type', StorageOperationType::Fill);

        $actual = Project::query()->findOrFail($project->id)->allVolumeStorages()->sole()->status;

        $this->assertSame(
            ProjectStorageStatus::Ready,
            $actual,
        );

        $this->assertSame(StorageOperationStatus::Done, $fill->status);
    }

    public function test_a_clone_that_fails_ends_the_work_of_filling_and_keeps_the_volume_waiting(): void
    {
        $import = $this->waitingImport(exitCode: 3);

        $this->runJob($import);

        $project = $this->domain(ProjectsApi::class)->findOrFailById($import->projectId->get());

        $fill = Project::query()->findOrFail($project->id)->allOperations()
            ->firstWhere('type', StorageOperationType::Fill);

        $this->assertSame(StorageOperationStatus::Failed, $fill->status);
        $this->assertSame(__('integrations.clone.commit_gone'), $fill->outcome->get());

        $actual = Project::query()->findOrFail($project->id)->allVolumeStorages()->sole()->status;

        $this->assertSame(
            ProjectStorageStatus::WaitingForFiles,
            $actual,
        );
    }

    public function test_an_import_whose_volume_is_still_being_made_waits_and_starts_no_clone(): void
    {
        $import = $this->importBeforeItsVolume(exitCode: 0);

        $this->runJob($import);

        $this->assertSame([], $this->docker->startedContainers);

        $this->assertSame(ImportStatus::Preparing, $this->statusOf($import));
    }

    public function test_a_retry_after_a_failed_clone_clones_into_a_new_volume(): void
    {
        $failed = $this->waitingImport(exitCode: 3);

        $this->runJob($failed);

        $this->agentsDisk();

        $fill = $this->dispatch(new RetryProjectImportCommand($failed->projectId->get()));
        $again = $this->importFilledBy($fill->id);
        $project = $this->domain(ProjectsApi::class)->findOrFailById($again->projectId->get());

        $preparing = Project::query()->findOrFail($project->id)->allOperations()
            ->where('type', StorageOperationType::PrepareVolume)
            ->sortByDesc('id')
            ->first();

        $this->app->make(Dispatcher::class)->dispatchSync(new PrepareProjectVolume($project->id, $preparing->id));

        $this->docker->startedContainers = [];

        $this->app->instance(DockerService::class, $this->dockerEndingWith(0, ''));

        $this->runJob($again);

        $volumes = Project::query()->findOrFail($project->id)->allVolumeStorages()->sortBy('id')->values();

        $this->assertCount(2, $volumes);
        $this->assertSame($volumes[1]->location, $this->docker->startedContainers[0]->mounts[0]->source->get());

        $this->assertSame(ImportStatus::Filled, $this->statusOf($again));
    }

    public function test_the_container_is_named_after_its_attempt_mounts_the_volume_and_holds_no_login(): void
    {
        $import = $this->waitingImport(exitCode: 0, branch: self::SECOND_BRANCH);

        $this->runJob($import);

        $start = $this->docker->startedContainers[0];
        $project = Project::query()->findOrFail($import->projectId->get());
        $volume = $project->allVolumeStorages()->sole()->location;

        $this->assertSame("journal-clone-{$import->id}-1", $start->name);
        $this->assertSame($volume, $start->mounts[0]->source->get());
        $this->assertSame('/clone', $start->mounts[0]->target);
        $this->assertSame(self::SECOND_BRANCH, $start->environment->valueOf('BRANCH')->get());
        $this->assertSame(self::SECOND_COMMIT, $start->environment->valueOf('COMMIT')->get());
        $this->assertStringNotContainsString($this->githubToken(), serialize($start));
        $this->assertSame(["journal-clone-{$import->id}-1"], $this->removedNames());
    }

    public function test_after_a_crash_the_container_of_the_attempt_is_read_before_a_new_one_starts(): void
    {
        $import = $this->waitingImport(exitCode: 0, hasLeftAttempt: true);

        $this->runJob($import);

        $this->assertSame([], $this->docker->startedContainers);
        $this->assertSame(["journal-clone-{$import->id}-1"], $this->removedNames());

        $this->assertDatabaseHas('repository_imports', [
            'id' => $import->id,
            'attempt' => 1,
            'token_digest' => null,
        ]);
    }

    #[WritesRecords('a first attempt whose worker was lost')]
    public function test_an_attempt_whose_container_is_gone_is_followed_by_a_second_attempt(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        RepositoryImport::query()->whereKey($import->id)->update(['attempt' => 1]);

        $this->runJob($import);

        $this->assertSame("journal-clone-{$import->id}-2", $this->docker->startedContainers[0]->name);
    }

    public function test_a_commit_that_is_gone_fails_the_import_and_says_to_choose_again(): void
    {
        $import = $this->waitingImport(exitCode: 3);

        $this->runJob($import);

        $fill = Project::query()->findOrFail($import->projectId->get())->getOperation($import->fillOperationId->get());

        $this->assertSame(ImportStatus::Failed, $this->statusOf($import));
        $this->assertSame(__('integrations.clone.commit_gone'), $fill->outcome->get());
    }

    public function test_an_import_that_is_no_longer_waiting_is_not_cloned_again(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->runJob($import);

        $this->docker->startedContainers = [];

        $this->runJob($import);

        $this->assertSame([], $this->docker->startedContainers);
    }

    public function test_an_import_whose_account_was_disconnected_fails_and_starts_no_clone(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->dispatch(new DeleteIntegrationAccountCommand($import->accountId));
        $this->runJob($import);

        $this->assertSame([], $this->docker->startedContainers);
        $this->assertSame(ImportStatus::Failed, $this->statusOf($import));
    }

    /**
     * How far the project keeps that the import came.
     */
    private function statusOf(RepositoryImportResource $import): ImportStatus
    {
        $statuses = $this->app->make(ImportStatusReader::class);

        return $statuses->statusOf($import->projectId->get(), $import->fillOperationId->get());
    }

    /**
     * The import that belongs to the work.
     */
    private function importFilledBy(string $fillId): RepositoryImportResource
    {
        return RepositoryImport::query()->forFill($fillId)->firstOrFail()->asResource();
    }

    /**
     * Runs the work that fills the project of the import.
     */
    private function runJob(RepositoryImportResource $import): void
    {
        $this->app->call(new BringProjectFiles($import->projectId->get(), $import->fillOperationId->get())->handle(...));
    }

    /**
     * A waiting import of a connected account whose volume is ready, with a Docker whose clone ends with the exit code; with
     * a left attempt, the import's first attempt started before a crash and its container is still there.
     */
    #[WritesRecords('a first attempt whose worker was lost')]
    private function waitingImport(
        int $exitCode,
        bool $hasLeftAttempt = false,
        string $branch = self::READABLE_BRANCH,
    ): RepositoryImportResource {
        $import = $this->importBeforeItsVolume($exitCode, $branch);
        $projectId = $import->projectId->get();
        $operations = Project::query()->findOrFail($projectId)->allOperations();
        $operation = $operations->firstWhere('type', StorageOperationType::PrepareVolume);
        $preparing = new PrepareProjectVolume($projectId, $operation->id);

        $this->agentsDisk();

        $this->app->make(Dispatcher::class)->dispatchSync($preparing);

        if ($hasLeftAttempt) {
            RepositoryImport::query()->whereKey($import->id)->update(['attempt' => 1]);
        }

        $dockerEndingWith = $this->dockerEndingWith($exitCode, $hasLeftAttempt ? "journal-clone-{$import->id}-1" : '');

        $this->app->instance(
            DockerService::class,
            $dockerEndingWith,
        );

        return $import;
    }

    /**
     * A waiting import of a connected account whose volume is not made yet, with a Docker whose clone ends with the exit
     * code.
     */
    private function importBeforeItsVolume(
        int $exitCode,
        string $branch = self::READABLE_BRANCH,
    ): RepositoryImportResource {
        $this->secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());

        Queue::fake();

        $this->agentsDisk();

        $import = $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData($branch)));

        $this->app->instance(DockerService::class, $this->dockerEndingWith($exitCode, ''));

        return $import;
    }

    /**
     * A Docker whose clone containers end with the exit code, holding the container of a first attempt by that name when
     * one was left.
     */
    private function dockerEndingWith(int $exitCode, string $leftAttempt): DockerService
    {
        $this->docker = new SeenDocker();

        $this->docker->exitCode = $exitCode;

        if ($leftAttempt !== '') {
            $this->docker->keepExited($leftAttempt, $exitCode);
        }

        return $this->docker;
    }

    /**
     * The names of the containers the job removed: a started one by the name it started with, a left one by its own.
     *
     * @return list<string>
     */
    private function removedNames(): array
    {
        $names = [];

        foreach ($this->docker->removedContainers as $id) {
            $position = (int) substr($id, strlen('container-')) - 1;

            $names[] = $this->docker->startedContainers[$position]->name ?? $id;
        }

        return $names;
    }

    /**
     * The GitHub token the account's secret holds.
     */
    private function githubToken(): string
    {
        return 'fake-token-for-tests';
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
     * A local host serving one bare repository by its owner and name, holding one commit on main with a README and the
     * attributes given, and that commit.
     *
     * @param  string  $repository
     * @param  string  $attributes
     * @return array{string, string}
     */
    private function repositoryHostWith(string $repository, string $attributes): array
    {
        $work = $this->temporaryFolder();
        $host = $this->temporaryFolder();

        File::put("{$work}/README.md", 'A repository to clone.');

        if ($attributes !== '') {
            File::put("{$work}/.gitattributes", $attributes);
        }

        Process::path($work)->run(['git', 'init', '--quiet', '-b', 'main'])->throw();
        Process::path($work)->run(['git', 'add', '.'])->throw();

        $commit = $this->commitIn($work);

        Process::run(['git', 'clone', '--quiet', '--bare', $work, "{$host}/{$repository}.git"])->throw();

        return ["file://{$host}", $commit];
    }

    /**
     * Adds a branch with a file and a commit of its own to the repository of the local host, and gives that commit.
     */
    private function pushBranchTo(string $host, string $repository, string $branch): string
    {
        $work = $this->temporaryFolder();
        $address = "{$host}/{$repository}.git";

        Process::run(['git', 'clone', '--quiet', $address, $work])->throw();

        Process::path($work)->run(['git', 'checkout', '--quiet', '-b', $branch])->throw();

        File::put("{$work}/ONLY-HERE.md", 'A file of this branch alone.');

        Process::path($work)->run(['git', 'add', '.'])->throw();

        $commit = $this->commitIn($work);

        Process::path($work)->run(['git', 'push', '--quiet', 'origin', $branch])->throw();

        return $commit;
    }

    /**
     * Commits what is staged in the folder, and gives the commit.
     */
    private function commitIn(string $folder): string
    {
        Process::path($folder)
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

        return trim(Process::path($folder)->run(['git', 'rev-parse', 'HEAD'])->throw()->output());
    }

    /**
     * Runs the clone image's script with the environment the image and the job give it.
     */
    private function runCloneScript(
        string $host,
        string $repository,
        Option|string $commit,
        string $folder,
        string $branch = 'main',
    ): ProcessResult {
        $owner = posix_geteuid().':'.posix_getegid();

        $environment = [
            'GIT_HOST' => $host,
            'REPOSITORY' => $repository,
            'BRANCH' => $branch,
            'CLONE_FOLDER' => $folder,
            'LOGIN_TOKEN' => self::TOKEN,
            'LOGIN_URL' => 'http://journal.invalid/integrations/imports/credentials',
            'CREDENTIAL_HELPER' => base_path('domain/Integrations/resources/git-clone/credential.sh'),
            'AGENT_OWNER' => $owner,
        ];

        foreach (Option::ensure($commit) as $known) {
            $environment['COMMIT'] = $known;
        }

        $script = base_path('domain/Integrations/resources/git-clone/clone.sh');

        return Process::env($environment)->run(['sh', $script]);
    }
}
