<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\Some;
use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Jobs\ChooseAccountForProject;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

/**
 * What a test of the Integrations domain seeds with: GitHub's answers played with fake values, a secret store held in
 * memory, and accounts that wait or are connected.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsIntegrations
{
    private const string FAKE_TOKEN = 'fake-token-for-tests';

    protected const string FAKE_LOGIN = 'octo-test';

    protected const string READABLE_REPOSITORY = 'octo-test/hello';

    protected const string READABLE_BRANCH = 'main';

    protected const string EMPTY_REPOSITORY = 'octo-test/empty';

    /**
     * A public address of GitHub's API.
     */
    protected const string GITHUB_ADDRESS = '140.82.121.6';

    /**
     * The repository name the fake login has already.
     */
    protected const string TAKEN_NAME = 'taken';

    protected const string READABLE_COMMIT = '7fd1a60b01f91b314f59955a4e4d4e80d8edf11d';

    /**
     * A second branch of the readable repository, past the first hundred.
     */
    protected const string SECOND_BRANCH = 'version-6';

    /**
     * The commit of the second branch.
     */
    protected const string SECOND_COMMIT = '0c5f4b8a9d1e2f3a4b5c6d7e8f9a0b1c2d3e4f5a';

    /**
     * A branch of the readable repository at the same commit as its default one.
     */
    protected const string SAME_COMMIT_BRANCH = 'feature/same';

    /**
     * How many branches the readable repository has beside those named.
     */
    protected const int UNNAMED_BRANCH_COUNT = 150;

    /**
     * Answers GitHub's API host with a public address, as the DNS would.
     */
    protected function setUpSeedsIntegrations(): void
    {
        $hosts = new NamedHostResolver(['api.github.com' => [self::GITHUB_ADDRESS]]);

        $this->app->instance(DnsHostResolver::class, $hosts);
    }

    /**
     * Plays GitHub's API: the token belongs to the fake login and reads one repository with its branches, and nothing
     * else.
     */
    protected function fakeGithub(): void
    {
        $git = 'api.github.com/repos/'.self::READABLE_REPOSITORY.'/git';
        $main = self::branchReference(self::READABLE_BRANCH, self::READABLE_COMMIT);
        $other = self::branchReference(self::SECOND_BRANCH, self::SECOND_COMMIT);
        $same = self::branchReference(self::SAME_COMMIT_BRANCH, self::READABLE_COMMIT);

        $unnamed = array_map(
            static fn (int $number): array => self::branchReference("fix/{$number}", self::READABLE_COMMIT),
            range(1, self::UNNAMED_BRANCH_COUNT),
        );

        Http::fake([
            'api.github.com/user' => Http::response([
                'id' => 4242,
                'login' => self::FAKE_LOGIN,
            ]),
            'api.github.com/user/repos*' => Http::response([
                [
                    'full_name' => self::READABLE_REPOSITORY,
                    'private' => false,
                    'updated_at' => '2026-12-01T10:00:00Z',
                ],
                [
                    'full_name' => 'octo-test/notes',
                    'private' => true,
                    'updated_at' => '2026-11-20T08:30:00Z',
                ],
            ]),
            "{$git}/matching-refs/heads/" => Http::response([$same, ...$unnamed, $main, $other]),
            "{$git}/ref/heads/".self::READABLE_BRANCH => Http::response($main),
            "{$git}/ref/heads/".self::SECOND_BRANCH => Http::response($other),
            "{$git}/ref/heads/".rawurlencode(self::SAME_COMMIT_BRANCH) => Http::response($same),
            'api.github.com/repos/'.self::READABLE_REPOSITORY => Http::response([
                'full_name' => self::READABLE_REPOSITORY,
                'default_branch' => self::READABLE_BRANCH,
            ]),
            'api.github.com/*' => Http::response(['message' => 'Not Found'], 404),
        ]);
    }

    /**
     * Plays GitHub's API for a repository without a commit, whose Git data it refuses as a conflict.
     */
    protected function fakeEmptyRepository(): void
    {
        $repository = 'api.github.com/repos/'.self::EMPTY_REPOSITORY;

        Http::fake([
            'api.github.com/user' => Http::response([
                'id' => 4242,
                'login' => self::FAKE_LOGIN,
            ]),
            "{$repository}/git/*" => Http::response(['message' => 'Git Repository is empty.'], 409),
            $repository => Http::response([
                'full_name' => self::EMPTY_REPOSITORY,
                'default_branch' => self::READABLE_BRANCH,
            ]),
        ]);
    }

    /**
     * A branch as GitHub answers it.
     *
     * @param  string  $name
     * @param  string  $commit
     * @return array<string, mixed>
     */
    private static function branchReference(string $name, string $commit): array
    {
        return [
            'ref' => "refs/heads/{$name}",
            'object' => [
                'sha' => $commit,
                'type' => 'commit',
            ],
        ];
    }

    /**
     * Plays GitHub's API for a publication: the token belongs to the fake login, and a new repository of any name is
     * made for it, except one of the taken name.
     */
    protected function fakeGithubRepositories(): void
    {
        Http::fake([
            'api.github.com/user' => Http::response([
                'id' => 4242,
                'login' => self::FAKE_LOGIN,
            ]),
            'api.github.com/user/repos' => static fn (Request $request) => $request['name'] === self::TAKEN_NAME
                ? Http::response(['message' => 'Repository creation failed.'], 422)
                : Http::response([
                    'full_name' => self::FAKE_LOGIN.'/'.$request['name'],
                    'private' => $request['private'],
                ], 201),
            'api.github.com/*' => Http::response(['message' => 'Not Found'], 404),
        ]);
    }

    /**
     * A project whose files the journal keeps in a new Git repository, ready to be published.
     */
    protected function publishableProject(): ProjectResource
    {
        $this->agentsDisk();

        $created = $this->dispatch(
            new CreateProjectCommand(CreateProjectData::new(name: 'Garden planner', startsRepository: true)),
        );

        return $this->domain(ProjectsApi::class)->findOrFailById($created->id);
    }

    /**
     * The agents' Docker, whose disk has room for a project's volume.
     */
    protected function agentsDisk(): SeenDocker
    {
        $docker = new SeenDocker();

        $docker->output = "Filesystem 1024-blocks Used Available Capacity Mounted on\n/dev/vda1 209715200 165675008 44040192 79% /files\n";

        $this->app->instance(DockerService::class, $docker);

        return $docker;
    }

    /**
     * What an import of the readable repository's previewed commit is made with, on the branch given.
     */
    protected function importData(string $branch = self::READABLE_BRANCH): CreateRepositoryImportData
    {
        $commit = $branch === self::SECOND_BRANCH ? self::SECOND_COMMIT : self::READABLE_COMMIT;

        return CreateRepositoryImportData::new(self::READABLE_REPOSITORY, $commit, $branch);
    }

    /**
     * A new account of the actor that waits for its token.
     */
    protected function waitingAccount(Actor $actor): IntegrationAccountResource
    {
        return $this->asActor(
            $actor,
            fn () => $this->dispatch(
                new CreateIntegrationAccountCommand(
                    CreateIntegrationAccountData::new(provider: IntegrationManifestData::GITHUB),
                ),
            ),
        );
    }

    /**
     * The account, with every repository open to it in each chat where nothing is set for it.
     */
    protected function openEverywhere(IntegrationAccountResource $account): IntegrationAccountResource
    {
        $this->seedAsCommand(static function () use ($account): void {
            $record = IntegrationAccount::query()->findOrFail($account->id);

            $record->setInNewChats($record->getOwnerActor(), ChatAccountAccess::All, followingIds: []);
        });

        return $account;
    }

    /**
     * A new account of the actor, connected with the fake token.
     */
    protected function connectedAccount(Actor $actor): IntegrationAccountResource
    {
        $waiting = $this->waitingAccount($actor);
        $code = $this->codeOf($waiting->id);

        return $this->dispatch(
            new UpdateIntegrationAccountCommand(
                $waiting->id,
                UpdateIntegrationAccountData::new(code: $code, token: self::FAKE_TOKEN),
            ),
        );
    }

    /**
     * One more GitHub account of the actor, connected with a token of its own under the name.
     */
    protected function namedAccount(Actor $actor, string $name, string $token): IntegrationAccountResource
    {
        $data = CreateIntegrationAccountData::new(IntegrationManifestData::GITHUB, $token, name: $name);

        return $this->asActor($actor, fn () => $this->dispatch(new CreateIntegrationAccountCommand($data)));
    }

    /**
     * A connected account of the actor whose reads wait for approval, as after its service declared other reads.
     */
    #[WritesRecords('reads an earlier version of the service declared')]
    protected function accountAwaitingApproval(Actor $actor): IntegrationAccountResource
    {
        $connected = $this->connectedAccount($actor);

        IntegrationAccount::query()->whereKey($connected->id)->update(['reads_hash' => null]);

        return $connected;
    }

    /**
     * Gives the project the account and has a worker check it, as the acting user.
     */
    protected function chooseAccount(string $accountId, string $projectId): void
    {
        $this->dispatch(new ChooseProjectGithubAccountCommand($accountId, $projectId));

        $choice = ProjectGithubAccount::query()->forProject($projectId)->sole();
        $job = new ChooseAccountForProject(
            $accountId,
            $projectId,
            $this->current()->actor()->actorId(),
            $choice->choice_id->get(),
        );

        $this->app->call([$job, 'handle']);
    }

    /**
     * The import of the repository after a worker checked it.
     */
    protected function imported(string $accountId, CreateRepositoryImportData $data): RepositoryImportResource
    {
        $import = $this->dispatch(new CreateRepositoryImportCommand($accountId, $data));

        $this->app->call([new CheckRepositoryImport($import->id), 'handle']);

        return RepositoryImport::query()->findOrFail($import->id)->asResource();
    }

    /**
     * An import of the readable repository whose clone failed, made with GitHub and the jobs faked.
     */
    protected function failedImport(string $branch = self::READABLE_BRANCH): RepositoryImportResource
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());
        $import = $this->imported($account->id, $this->importData($branch));

        $this->failImport($import);

        return $import;
    }

    /**
     * Ends the work that fills the project of the import, as its files did not come.
     */
    protected function failImport(RepositoryImportResource $import): void
    {
        $data = UpdateStorageOperationData::failedWith(new Some(__('integrations.clone.commit_gone')));

        $this->endImport($import, $data);
    }

    /**
     * Ends the work that fills the project of the import, whose files are there.
     */
    protected function completeImport(RepositoryImportResource $import): void
    {
        $this->endImport($import, UpdateStorageOperationData::filled());
    }

    /**
     * Ends the work that fills the project of the import in that way.
     */
    private function endImport(RepositoryImportResource $import, UpdateStorageOperationData $data): void
    {
        $command = new UpdateStorageOperationCommand($import->projectId->get(), $import->fillOperationId->get(), $data);

        $this->dispatch($command);
    }

    /**
     * Ships a file of GitHub that connects in another way, so no account from before is approved for it.
     */
    protected function connectGithubInAnotherWay(): void
    {
        $githubFile = storage_path('framework/testing/github-'.uniqid().'.json');
        $files = new Filesystem();

        $shipped = $files->json(IntegrationRegistry::GITHUB_FILE);
        $changed = json_encode([
            ...$shipped,
            'version' => 3,
        ], JSON_THROW_ON_ERROR);

        $files->ensureDirectoryExists(dirname($githubFile));

        $files->put($githubFile, $changed);

        $this->app->instance(IntegrationRegistry::class, new IntegrationRegistry($files, $githubFile));

        $this->beforeApplicationDestroyed(static fn (): bool => $files->delete($githubFile));
    }

    /**
     * The one-time code the waiting account holds.
     */
    protected function codeOf(string $accountId): string
    {
        $integrationAccount = IntegrationAccount::query()->findOrFail($accountId);

        return $integrationAccount->oneTimeCode()->get();
    }
}
